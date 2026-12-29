<?php

namespace Plugins\KnowledgeBase\Models;

use Database\Factories\KnowledgeBaseCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Plugins\KnowledgeBase\Support\KnowledgeBaseSlug;

#[Fillable(['name', 'description', 'sort_order'])]
class KnowledgeBaseCategory extends Model
{
    /** @use HasFactory<KnowledgeBaseCategoryFactory> */
    use HasFactory;

    protected static function newFactory(): KnowledgeBaseCategoryFactory
    {
        return KnowledgeBaseCategoryFactory::new();
    }

    protected static function booted(): void
    {
        static::creating(static function (self $category): void {
            $category->slug = KnowledgeBaseSlug::unique(self::query(), $category->name, 150);
        });
    }

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    public function articles(): HasMany
    {
        return $this->hasMany(KnowledgeBaseArticle::class);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name')->orderBy('id');
    }
}
