<?php

namespace Plugins\KnowledgeBase;

use App\Core\Accounts\User;
use App\Services\AuditLogger;
use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;
use Plugins\KnowledgeBase\Models\KnowledgeBaseCategory;

final class KnowledgeBaseAudit
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function article(string $action, KnowledgeBaseArticle $article, ?User $actor, array $context = []): void
    {
        $this->audit->record('knowledge_base.article.'.$action, $actor, $article, [
            'title' => $article->title,
            'status' => $article->status,
            ...$context,
        ]);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function category(string $action, KnowledgeBaseCategory $category, ?User $actor, array $context = []): void
    {
        $this->audit->record('knowledge_base.category.'.$action, $actor, $category, [
            'name' => $category->name,
            ...$context,
        ]);
    }
}
