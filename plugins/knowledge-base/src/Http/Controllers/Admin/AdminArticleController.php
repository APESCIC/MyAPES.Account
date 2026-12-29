<?php

namespace Plugins\KnowledgeBase\Http\Controllers\Admin;

use App\Core\Content\RichText;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;
use Plugins\KnowledgeBase\Models\KnowledgeBaseCategory;
use Plugins\KnowledgeBase\Services\ArticleStatsRecorder;
use Plugins\KnowledgeBase\Services\KnowledgeBaseArticleAdmin;

class AdminArticleController extends Controller
{
    public function index(Request $request, ArticleStatsRecorder $stats): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'service' => (string) $request->query('service', ''),
            'category' => $request->query('category'),
        ];

        $articles = KnowledgeBaseArticle::query()
            ->with('category')
            ->when($filters['q'] !== '', function ($query) use ($filters): void {
                $needle = '%'.addcslashes($filters['q'], '%_\\').'%';
                $query->where(function ($inner) use ($needle): void {
                    $inner->where('title', 'like', $needle)
                        ->orWhere('keywords', 'like', $needle)
                        ->orWhere('search_text', 'like', $needle);
                });
            })
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['service'] !== '', fn ($query) => $query->where('service', $filters['service']))
            ->when($filters['category'] !== null && $filters['category'] !== '', function ($query) use ($filters): void {
                if ($filters['category'] === 'none') {
                    $query->whereNull('knowledge_base_category_id');
                } else {
                    $query->where('knowledge_base_category_id', (int) $filters['category']);
                }
            })
            ->ordered()
            ->get();

        $statusCounts = KnowledgeBaseArticle::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $articleStats = [];
        foreach ($articles as $article) {
            $articleStats[$article->id] = $stats->totalsForArticle((int) $article->id);
        }

        return view('knowledge_base::admin.index', [
            'articles' => $articles,
            'articleStats' => $articleStats,
            'categories' => KnowledgeBaseCategory::query()->ordered()->withCount('articles')->get(),
            'filters' => $filters,
            'statusCounts' => $statusCounts,
            'statuses' => KnowledgeBaseArticle::STATUSES,
            'services' => KnowledgeBaseArticle::SERVICES,
        ]);
    }

    public function create(): View
    {
        return view('knowledge_base::admin.articles.form', [
            'article' => new KnowledgeBaseArticle,
            'categories' => KnowledgeBaseCategory::query()->ordered()->get(),
            'services' => KnowledgeBaseArticle::SERVICES,
        ]);
    }

    public function store(Request $request, KnowledgeBaseArticleAdmin $admin, RichText $richText): RedirectResponse
    {
        $validated = $this->validateArticle($request);

        $article = $admin->create($request->user(), [
            ...$validated,
            'body' => $richText->clean($validated['body']),
            'status' => KnowledgeBaseArticle::STATUS_DRAFT,
        ]);

        return redirect()
            ->route('admin.knowledge-base.articles.edit', $article)
            ->with('status', __('knowledge_base::ui.admin.article_saved'));
    }

    public function edit(KnowledgeBaseArticle $article, RichText $richText): View
    {
        return view('knowledge_base::admin.articles.form', [
            'article' => $article,
            'categories' => KnowledgeBaseCategory::query()->ordered()->get(),
            'services' => KnowledgeBaseArticle::SERVICES,
            'bodyForEditor' => $richText->forEditor($article->body),
        ]);
    }

    public function update(
        Request $request,
        KnowledgeBaseArticle $article,
        KnowledgeBaseArticleAdmin $admin,
        RichText $richText,
    ): RedirectResponse {
        $validated = $this->validateArticle($request);

        $admin->update($request->user(), $article, [
            ...$validated,
            'body' => $richText->clean($validated['body']),
        ]);

        return redirect()
            ->route('admin.knowledge-base.articles.edit', $article)
            ->with('status', __('knowledge_base::ui.admin.article_saved'));
    }

    public function publish(Request $request, KnowledgeBaseArticle $article, KnowledgeBaseArticleAdmin $admin): RedirectResponse
    {
        $admin->publish($request->user(), $article);

        return redirect()
            ->route('admin.knowledge-base.articles.edit', $article)
            ->with('status', __('knowledge_base::ui.admin.article_published'));
    }

    public function archive(Request $request, KnowledgeBaseArticle $article, KnowledgeBaseArticleAdmin $admin): RedirectResponse
    {
        $admin->archive($request->user(), $article);

        return redirect()
            ->route('admin.knowledge-base.articles.edit', $article)
            ->with('status', __('knowledge_base::ui.admin.article_archived'));
    }

    public function restore(Request $request, KnowledgeBaseArticle $article, KnowledgeBaseArticleAdmin $admin): RedirectResponse
    {
        $admin->restoreToDraft($request->user(), $article);

        return redirect()
            ->route('admin.knowledge-base.articles.edit', $article)
            ->with('status', __('knowledge_base::ui.admin.article_restored'));
    }

    public function move(Request $request, KnowledgeBaseArticle $article, KnowledgeBaseArticleAdmin $admin): RedirectResponse
    {
        $validated = $request->validate([
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        $admin->moveArticle($article, $validated['direction']);

        return redirect()->route('admin.knowledge-base.index', $request->only(['q', 'status', 'service', 'category']));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateArticle(Request $request): array
    {
        if ($request->input('knowledge_base_category_id') === '') {
            $request->merge(['knowledge_base_category_id' => null]);
        }

        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:65000'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'service' => ['required', Rule::in(KnowledgeBaseArticle::SERVICES)],
            'knowledge_base_category_id' => ['nullable', 'integer', 'exists:knowledge_base_categories,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [], [
            'knowledge_base_category_id' => __('knowledge_base::ui.admin.fields.category'),
        ]);
    }
}