<?php

namespace Plugins\KnowledgeBase\Support;

use Plugins\KnowledgeBase\Contracts\PublishedArticleLookup;
use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;
use Plugins\KnowledgeBase\Services\ArticleSearch;

final class ArticlePublishedLookup implements PublishedArticleLookup
{
    public function __construct(private readonly ArticleSearch $search)
    {
    }

    public function suggest(?string $term = null, int $limit = 3): array
    {
        $limit = max(1, min(3, $limit));
        $articles = ($term !== null && trim($term) !== '')
            ? $this->search->published(trim($term), null, null, $limit)
            : $this->search->popular(null, $limit);

        if ($articles->isEmpty()) {
            $articles = $this->search->published(null, null, null, $limit);
        }

        return $articles
            ->filter(fn (KnowledgeBaseArticle $article): bool => $article->isPublished())
            ->take($limit)
            ->map(fn (KnowledgeBaseArticle $article): array => $this->present($article))
            ->values()
            ->all();
    }

    public function findPublished(string $slug): ?array
    {
        $article = $this->search->findPublishedBySlug($slug);
        if ($article === null || ! $article->isPublished()) {
            return null;
        }

        return $this->present($article);
    }

    /**
     * @return array{slug: string, title: string, url: string, summary: string, insert_text: string}
     */
    private function present(KnowledgeBaseArticle $article): array
    {
        $url = route('help-centre.articles.show', $article->slug);

        return [
            'slug' => $article->slug,
            'title' => $article->title,
            'url' => $url,
            'summary' => $article->excerpt(),
            'insert_text' => $article->title."\n".$url,
        ];
    }
}
