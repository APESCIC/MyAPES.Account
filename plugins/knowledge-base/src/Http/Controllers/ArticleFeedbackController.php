<?php

namespace Plugins\KnowledgeBase\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Plugins\KnowledgeBase\Services\ArticleSearch;
use Plugins\KnowledgeBase\Services\ArticleStatsRecorder;
use Plugins\KnowledgeBase\Support\HelpCentreService;
use Plugins\KnowledgeBase\Support\KnowledgeBaseState;

class ArticleFeedbackController extends Controller
{
    public function __construct(
        private readonly ArticleSearch $search,
        private readonly ArticleStatsRecorder $stats,
        private readonly HelpCentreService $helpCentre,
        private readonly KnowledgeBaseState $state,
    ) {}

    public function store(Request $request, string $slug): RedirectResponse
    {
        abort_unless($this->state->enabled(), 404);

        $article = $this->search->findPublishedBySlug($slug, $this->helpCentre->serviceFromRequest($request));
        abort_if($article === null, 404);

        $helpful = $request->validate([
            'helpful' => ['required', Rule::in(['yes', 'no'])],
        ])['helpful'] === 'yes';

        $sessionKey = 'kb_article_feedback_'.$article->id;
        if (! $request->session()->get($sessionKey, false)) {
            $this->stats->recordFeedback((int) $article->id, $helpful);
            $request->session()->put($sessionKey, true);
        }

        return redirect()
            ->route('help-centre.articles.show', array_merge(
                ['slug' => $article->slug],
                $this->helpCentre->appendService($this->helpCentre->serviceFromRequest($request)),
            ))
            ->with('status', __('knowledge_base::ui.public.feedback_thanks'));
    }
}