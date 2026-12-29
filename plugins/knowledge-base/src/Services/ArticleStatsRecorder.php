<?php

namespace Plugins\KnowledgeBase\Services;

use Plugins\KnowledgeBase\Models\KnowledgeBaseArticleStat;

final class ArticleStatsRecorder
{
    public function recordView(int $articleId): void
    {
        $this->increment($articleId, 'views');
    }

    public function recordFeedback(int $articleId, bool $helpful): void
    {
        $this->increment($articleId, $helpful ? 'helpful_yes' : 'helpful_no');
    }

    /**
     * @return array{views: int, helpful_yes: int, helpful_no: int, helpful_percent: ?int}
     */
    public function totalsForArticle(int $articleId, int $days = 30): array
    {
        $from = now()->subDays($days)->toDateString();

        $row = KnowledgeBaseArticleStat::query()
            ->where('knowledge_base_article_id', $articleId)
            ->where('date', '>=', $from)
            ->selectRaw('COALESCE(SUM(views), 0) as view_total')
            ->selectRaw('COALESCE(SUM(helpful_yes), 0) as yes_total')
            ->selectRaw('COALESCE(SUM(helpful_no), 0) as no_total')
            ->first();

        $yes = (int) ($row->yes_total ?? 0);
        $no = (int) ($row->no_total ?? 0);
        $votes = $yes + $no;

        return [
            'views' => (int) ($row->view_total ?? 0),
            'helpful_yes' => $yes,
            'helpful_no' => $no,
            'helpful_percent' => $votes > 0 ? (int) round(($yes / $votes) * 100) : null,
        ];
    }

    private function increment(int $articleId, string $column): void
    {
        $today = now()->toDateString();

        $updated = KnowledgeBaseArticleStat::query()
            ->where('knowledge_base_article_id', $articleId)
            ->whereDate('date', $today)
            ->increment($column);

        if ($updated === 0) {
            KnowledgeBaseArticleStat::query()->create([
                'knowledge_base_article_id' => $articleId,
                'date' => $today,
                'views' => $column === 'views' ? 1 : 0,
                'helpful_yes' => $column === 'helpful_yes' ? 1 : 0,
                'helpful_no' => $column === 'helpful_no' ? 1 : 0,
            ]);
        }
    }
}