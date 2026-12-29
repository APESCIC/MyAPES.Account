<?php

namespace Plugins\KnowledgeBase\Services;

use App\Core\Accounts\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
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
            if (! array_key_exists('sort_order', $attributes)) {
                $article->sort_order = $this->nextArticleSortOrder($article->knowledge_base_category_id);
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

        $query = KnowledgeBaseArticle::query()->when(
            $article->knowledge_base_category_id === null,
            fn (Builder $builder) => $builder->whereNull('knowledge_base_category_id'),
            fn (Builder $builder) => $builder->where('knowledge_base_category_id', $article->knowledge_base_category_id),
        );

        $this->moveInOrderedList($article, $direction, $query->orderBy('sort_order')->orderBy('id'));
    }

    public function createCategory(User $actor, array $attributes): KnowledgeBaseCategory
    {
        return DB::transaction(function () use ($actor, $attributes): KnowledgeBaseCategory {
            $category = new KnowledgeBaseCategory($attributes);
            if (! array_key_exists('sort_order', $attributes)) {
                $category->sort_order = $this->nextCategorySortOrder();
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

        $this->moveInOrderedList(
            $category,
            $direction,
            KnowledgeBaseCategory::query()->orderBy('sort_order')->orderBy('id'),
        );
    }

    private function nextArticleSortOrder(?int $categoryId): int
    {
        $query = KnowledgeBaseArticle::query();
        if ($categoryId === null) {
            $query->whereNull('knowledge_base_category_id');
        } else {
            $query->where('knowledge_base_category_id', $categoryId);
        }

        return (int) $query->max('sort_order') + 1;
    }

    private function nextCategorySortOrder(): int
    {
        return (int) KnowledgeBaseCategory::query()->max('sort_order') + 1;
    }

    /**
     * @param  Builder<KnowledgeBaseArticle>|Builder<KnowledgeBaseCategory>  $orderedQuery
     */
    private function moveInOrderedList(Model $item, string $direction, Builder $orderedQuery): void
    {
        $itemKey = (int) $item->getKey();

        /** @var EloquentCollection<int, Model> $items */
        $items = $orderedQuery->get();
        $index = $items->search(static fn (Model $row): bool => (int) $row->getKey() === $itemKey);

        if ($index === false) {
            return;
        }

        $targetIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if ($targetIndex < 0 || $targetIndex >= $items->count()) {
            return;
        }

        $current = $items[$index];
        $neighbor = $items[$targetIndex];

        if ((int) $current->getAttribute('sort_order') === (int) $neighbor->getAttribute('sort_order')) {
            foreach ($items->values() as $position => $row) {
                $row->forceFill(['sort_order' => $position + 1])->saveQuietly();
            }

            $items = $orderedQuery->get();
            $index = $items->search(static fn (Model $row): bool => (int) $row->getKey() === $itemKey);
            if ($index === false) {
                return;
            }

            $targetIndex = $direction === 'up' ? $index - 1 : $index + 1;
            if ($targetIndex < 0 || $targetIndex >= $items->count()) {
                return;
            }

            $current = $items[$index];
            $neighbor = $items[$targetIndex];
        }

        $currentOrder = (int) $current->getAttribute('sort_order');
        $neighborOrder = (int) $neighbor->getAttribute('sort_order');
        $current->forceFill(['sort_order' => $neighborOrder])->save();
        $neighbor->forceFill(['sort_order' => $currentOrder])->save();
    }
}