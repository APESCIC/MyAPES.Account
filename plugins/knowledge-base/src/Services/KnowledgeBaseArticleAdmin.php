<?php

namespace Plugins\KnowledgeBase\Services;

use App\Core\Accounts\User;
use Illuminate\Support\Facades\DB;
use Plugins\KnowledgeBase\KnowledgeBaseAudit;
use Plugins\KnowledgeBase\Models\KnowledgeBaseArticle;
use Plugins\KnowledgeBase\Models\KnowledgeBaseCategory;

final class KnowledgeBaseArticleAdmin
{
    public function __construct(private readonly KnowledgeBaseAudit $audit) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $actor, array $attributes): KnowledgeBaseArticle
    {
        return DB::transaction(function () use ($actor, $attributes): KnowledgeBaseArticle {
            $article = new KnowledgeBaseArticle($attributes);
            $article->created_by = $actor->id;
            $article->updated_by = $actor->id;
            if ($article->sort_order === 0) {
                $article->sort_order = $this->nextSortOrder($article->knowledge_base_category_id);
            }
            $article->save();

            $this->audit->article('created', $article, $actor);

            return $article;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $actor, KnowledgeBaseArticle $article, array $attributes): KnowledgeBaseArticle
    {
        return DB::transaction(function () use ($actor, $article, $attributes): KnowledgeBaseArticle {
            $article->fill($attributes);
            $article->updated_by = $actor->id;
            $article->save();

            $this->audit->article('updated', $article, $actor);

            return $article;
        });
    }

    public function publish(User $actor, KnowledgeBaseArticle $article): KnowledgeBaseArticle
    {
        return DB::transaction(function () use ($actor, $article): KnowledgeBaseArticle {
            $article->forceFill([
                'status' => KnowledgeBaseArticle::STATUS_PUBLISHED,
                'published_at' => $article->published_at ?? now(),
                'updated_by' => $actor->id,
            ])->save();

            $this->audit->article('published', $article, $actor);

            return $article;
        });
    }

    public function archive(User $actor, KnowledgeBaseArticle $article): KnowledgeBaseArticle
    {
        return DB::transaction(function () use ($actor, $article): KnowledgeBaseArticle {
            $article->forceFill([
                'status' => KnowledgeBaseArticle::STATUS_ARCHIVED,
                'updated_by' => $actor->id,
            ])->save();

            $this->audit->article('archived', $article, $actor);

            return $article;
        });
    }

    public function restoreToDraft(User $actor, KnowledgeBaseArticle $article): KnowledgeBaseArticle
    {
        return DB::transaction(function () use ($actor, $article): KnowledgeBaseArticle {
            $article->forceFill([
                'status' => KnowledgeBaseArticle::STATUS_DRAFT,
                'updated_by' => $actor->id,
            ])->save();

            $this->audit->article('restored', $article, $actor, ['status' => KnowledgeBaseArticle::STATUS_DRAFT]);

            return $article;
        });
    }

    public function moveArticle(KnowledgeBaseArticle $article, string $direction): void
    {
        $direction = $direction === 'up' ? 'up' : 'down';

        $swap = KnowledgeBaseArticle::query()
            ->when(
                $article->knowledge_base_category_id === null,
                fn ($query) => $query->whereNull('knowledge_base_category_id'),
                fn ($query) => $query->where('knowledge_base_category_id', $article->knowledge_base_category_id),
            )
            ->when(
                $direction === 'up',
                fn ($query) => $query
                    ->where('sort_order', '<', $article->sort_order)
                    ->orderByDesc('sort_order'),
                fn ($query) => $query
                    ->where('sort_order', '>', $article->sort_order)
                    ->orderBy('sort_order'),
            )
            ->first();

        if ($swap === null) {
            return;
        }

        $current = $article->sort_order;
        $article->forceFill(['sort_order' => $swap->sort_order])->save();
        $swap->forceFill(['sort_order' => $current])->save();
    }

    public function createCategory(User $actor, array $attributes): KnowledgeBaseCategory
    {
        return DB::transaction(function () use ($actor, $attributes): KnowledgeBaseCategory {
            $category = new KnowledgeBaseCategory($attributes);
            if ($category->sort_order === 0) {
                $category->sort_order = (int) KnowledgeBaseCategory::query()->max('sort_order') + 1;
            }
            $category->save();

            $this->audit->category('created', $category, $actor);

            return $category;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateCategory(User $actor, KnowledgeBaseCategory $category, array $attributes): KnowledgeBaseCategory
    {
        return DB::transaction(function () use ($actor, $category, $attributes): KnowledgeBaseCategory {
            $category->fill($attributes)->save();

            $this->audit->category('updated', $category, $actor);

            return $category;
        });
    }

    public function deleteCategory(User $actor, KnowledgeBaseCategory $category): void
    {
        DB::transaction(function () use ($actor, $category): void {
            KnowledgeBaseArticle::query()
                ->where('knowledge_base_category_id', $category->id)
                ->update(['knowledge_base_category_id' => null]);

            $this->audit->category('deleted', $category, $actor);
            $category->delete();
        });
    }

    public function moveCategory(KnowledgeBaseCategory $category, string $direction): void
    {
        $direction = $direction === 'up' ? 'up' : 'down';

        $swap = KnowledgeBaseCategory::query()
            ->when(
                $direction === 'up',
                fn ($query) => $query
                    ->where('sort_order', '<', $category->sort_order)
                    ->orderByDesc('sort_order'),
                fn ($query) => $query
                    ->where('sort_order', '>', $category->sort_order)
                    ->orderBy('sort_order'),
            )
            ->first();

        if ($swap === null) {
            return;
        }

        $current = $category->sort_order;
        $category->forceFill(['sort_order' => $swap->sort_order])->save();
        $swap->forceFill(['sort_order' => $current])->save();
    }

    private function nextSortOrder(?int $categoryId): int
    {
        $query = KnowledgeBaseArticle::query();
        if ($categoryId === null) {
            $query->whereNull('knowledge_base_category_id');
        } else {
            $query->where('knowledge_base_category_id', $categoryId);
        }

        return (int) $query->max('sort_order') + 1;
    }
}