<?php

namespace Plugins\KnowledgeBase\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Plugins\KnowledgeBase\KnowledgeBaseAbilities;
use Plugins\KnowledgeBase\Services\ArticleSearch;

class StaffArticleController extends Controller
{
    public function search(Request $request, ArticleSearch $search): JsonResponse
    {
        abort_unless($request->user()?->can(KnowledgeBaseAbilities::VIEW), 403);

        $term = $request->validate([
            'q' => ['required', 'string', 'max:200'],
        ])['q'];

        $articles = $search->published($term, null, null, 10);

        return response()->json([
            'articles' => $articles->map(static fn ($article): array => [
                'id' => $article->id,
                'title' => $article->title,
                'summary' => $article->excerpt(120),
                'url' => route('help-centre.articles.show', $article->slug),
            ])->values()->all(),
        ]);
    }

    public function suggest(Request $request, ArticleSearch $search): JsonResponse
    {
        abort_unless($request->user()?->can(KnowledgeBaseAbilities::VIEW), 403);

        $term = $request->validate([
            'q' => ['required', 'string', 'max:300'],
        ])['q'];

        $articles = $search->published($term, null, null, 3);

        return response()->json([
            'articles' => $articles->map(static fn ($article): array => [
                'id' => $article->id,
                'title' => $article->title,
                'url' => route('help-centre.articles.show', $article->slug),
            ])->values()->all(),
        ]);
    }
}