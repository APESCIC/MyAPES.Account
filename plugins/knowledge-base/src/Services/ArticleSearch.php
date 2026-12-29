<?php

namespace Plugins\KnowledgeBase\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;
use Plugins\KnowledgeBase\Models\KnowledgeBaseArticleStat;

final class ArticleSearch
{
    /**
     * @return Collection<int, KnowledgeBaseArticle>
     */
    public function published(
        ?string $term = null,
        ?string $service = null,
        ?int $categoryId = null,
        int $limit = 50,
    ): Collection {
        $query = $this->baseQuery($service, $categoryId);

        if ($term !== null && trim($term) !== '') {
            $this->applyTerm($query, trim($term));
        }

        return $query->ordered()->limit($limit)->get();
    }

    public function findPublishedBySlug(string $slug, ?string $service = null): ?KnowledgeBaseArticle
    {
        $query = KnowledgeBaseArticle::query()->published()->where('slug', $slug);

        if ($service !== null && $service !== '') {
            $query->where('service', $service);
        }

        return $query->first();
    }

    /**
     * @return Collection<int, KnowledgeBaseArticle>
     */
    public function related(KnowledgeBaseArticle $article, int $limit = 3): Collection
    {
        $query = KnowledgeBaseArticle::query()
            ->published()
            ->where('id', '!=', $article->id)
            ->where('service', $article->service);

        if ($article->knowledge_base_category_id !== null) {
            $query->where('knowledge_base_category_id', $article->knowledge_base_category_id);
        }

        return $query->ordered()->limit($limit)->get();
    }

    /**
     * @return Collection<int, KnowledgeBaseArticle>
     */
    public function popular(?string $service = null, int $limit = 5, int $viewDays = 30): Collection
    {
        $from = now()->subDays($viewDays)->toDateString();
        $table = (new KnowledgeBaseArticle)->getTable();
        $statsTable = (new KnowledgeBaseArticleStat)->getTable();

        $viewTotals = KnowledgeBaseArticleStat::query()
            ->select('knowledge_base_article_id', DB::raw('COALESCE(SUM(views), 0) as recent_views'))
            ->where('date', '>=', $from)
            ->groupBy('knowledge_base_article_id');

        $query = $this->baseQuery($service, null)
            ->select("{$table}.*")
            ->leftJoinSub($viewTotals, 'kb_view_totals', function ($join) use ($table): void {
                $join->on('kb_view_totals.knowledge_base_article_id', '=', "{$table}.id");
            });

        return $query
            ->orderByDesc('recent_views')
            ->orderByDesc("{$table}.published_at")
            ->orderByDesc("{$table}.id")
            ->limit($limit)
            ->get();
    }

    private function baseQuery(?string $service, ?int $categoryId): Builder
    {
        $query = KnowledgeBaseArticle::query()->published()->with('category');

        if ($service !== null && $service !== '') {
            $query->where('service', $service);
        }

        if ($categoryId !== null) {
            $query->where('knowledge_base_category_id', $categoryId);
        }

        return $query;
    }

    private function applyTerm(Builder $query, string $term): void
    {
        $escaped = addcslashes($term, '%_\\');
        $like = '%'.$escaped.'%';

        $query->where(function (Builder $inner) use ($like): void {
            $inner->where('title', 'like', $like)
                ->orWhere('keywords', 'like', $like)
                ->orWhere('search_text', 'like', $like);
        });
    }
}