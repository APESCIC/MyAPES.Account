<?php

namespace Plugins\KnowledgeBase\Contracts;

interface PublishedArticleLookup
{
    /**
     * @return list<array{slug: string, title: string, url: string, summary: string, insert_text: string}>
     */
    public function suggest(?string $term = null, int $limit = 3): array;

    /**
     * @return array{slug: string, title: string, url: string, summary: string, insert_text: string}|null
     */
    public function findPublished(string $slug): ?array;
}
