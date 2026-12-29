<?php

namespace Plugins\KnowledgeBase\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Plugins\KnowledgeBase\Models\KnowledgeBaseCategory;
use Plugins\KnowledgeBase\Services\ArticleSearch;
use Plugins\KnowledgeBase\Services\ArticleStatsRecorder;
use Plugins\KnowledgeBase\Support\HelpCentreService;
use Plugins\KnowledgeBase\Support\KnowledgeBaseState;

class HelpCentreController extends Controller
{
    public function __construct(
        private readonly ArticleSearch $search,
        private readonly HelpCentreService $helpCentre,
        private readonly KnowledgeBaseState $state,
        private readonly ArticleStatsRecorder $stats,
    ) {}

    public function publicSuggest(Request $request): JsonResponse
    {
        $this->abortUnlessEnabled();

        $term = $request->validate([
            'q' => ['required', 'string', 'max:200'],
        ])['q'];

        $articles = $this->search->published($term, $this->helpCentre->serviceFromRequest($request), null, 3);

        return response()->json([
            'articles' => $articles->map(static fn ($article): array => [
                'title' => $article->title,
                'url' => route('help-centre.articles.show', $article->slug),
            ])->values()->all(),
        ]);
    }

    public function index(Request $request): View
    {
        $this->abortUnlessEnabled();

        $service = $this->helpCentre->serviceFromRequest($request);
        $categories = KnowledgeBaseCategory::query()
            ->ordered()
            ->withCount(['articles' => fn ($query) => $query->published()->when(
                $service !== null,
                fn ($inner) => $inner->where('service', $service),
            )])
            ->get()
            ->filter(fn (KnowledgeBaseCategory $category): bool => $category->articles_count > 0)
            ->values();

        $popular = $this->search->popular($service);
        $hasArticles = $categories->isNotEmpty() || $popular->isNotEmpty();

        return view('knowledge_base::public.index', [
            'service' => $service,
            'categories' => $categories,
            'popular' => $popular,
            'hasArticles' => $hasArticles,
        ]);
    }

    public function search(Request $request): View
    {
        $this->abortUnlessEnabled();

        $service = $this->helpCentre->serviceFromRequest($request);
        $term = trim((string) $request->query('q', ''));
        $articles = $term === ''
            ? collect()
            : $this->search->published($term, $service);

        return view('knowledge_base::public.search', [
            'service' => $service,
            'term' => $term,
            'articles' => $articles,
        ]);
    }

    public function category(Request $request, string $slug): View
    {
        $this->abortUnlessEnabled();

        $service = $this->helpCentre->serviceFromRequest($request);
        $category = KnowledgeBaseCategory::query()->where('slug', $slug)->firstOrFail();
        $articles = $this->search->published(null, $service, $category->id);

        if ($articles->isEmpty()) {
            abort(404);
        }

        return view('knowledge_base::public.category', [
            'service' => $service,
            'category' => $category,
            'articles' => $articles,
        ]);
    }

    public function article(Request $request, string $slug): View
    {
        $this->abortUnlessEnabled();

        $service = $this->helpCentre->serviceFromRequest($request);
        $article = $this->search->findPublishedBySlug($slug, $service);

        abort_if($article === null, 404);

        $viewKey = 'kb_article_view_'.$article->id;
        if (! $request->session()->get($viewKey, false)) {
            $this->stats->recordView((int) $article->id);
            $request->session()->put($viewKey, true);
        }

        return view('knowledge_base::public.article', [
            'service' => $service,
            'article' => $article,
            'related' => $this->search->related($article),
            'feedbackGiven' => (bool) $request->session()->get('kb_article_feedback_'.$article->id, false),
        ]);
    }

    private function abortUnlessEnabled(): void
    {
        abort_unless($this->state->enabled(), 404);
    }
}