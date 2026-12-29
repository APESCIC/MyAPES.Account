<?php

namespace Plugins\KnowledgeBase\Models;

use App\Core\Content\SanitisedHtml;
use Database\Factories\KnowledgeBaseArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Plugins\KnowledgeBase\Support\KnowledgeBaseSlug;

#[Fillable([
    'knowledge_base_category_id',
    'title',
    'summary',
    'body',
    'keywords',
    'service',
    'status',
    'sort_order',
    'published_at',
    'created_by',
    'updated_by',
])]
class KnowledgeBaseArticle extends Model
{
    /** @use HasFactory<KnowledgeBaseArticleFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [self::STATUS_DRAFT, self::STATUS_PUBLISHED, self::STATUS_ARCHIVED];

    public const SERVICES = ['apes-cic', 'shelter-rescue', 'pet-care-clinic'];

    protected $attributes = [
        'status' => self::STATUS_DRAFT,
        'service' => 'apes-cic',
        'sort_order' => 0,
    ];

    protected static function newFactory(): KnowledgeBaseArticleFactory
    {
        return KnowledgeBaseArticleFactory::new();
    }

    protected static function booted(): void
    {
        static::creating(static function (self $article): void {
            $article->slug = KnowledgeBaseSlug::unique(self::query(), $article->title, 200);
        });

        static::saving(static function (self $article): void {
            $article->search_text = self::plainText((string) $article->body);
        });
    }

    protected function casts(): array
    {
        return [
            'body' => SanitisedHtml::class,
            'published_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public static function plainText(string $html): string
    {
        $spaced = preg_replace('/<[^>]+>/', ' ', $html) ?? $html;

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode($spaced, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(KnowledgeBaseCategory::class, 'knowledge_base_category_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('status'), self::STATUS_PUBLISHED);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy($query->qualifyColumn('sort_order'))
            ->orderBy($query->qualifyColumn('title'))
            ->orderBy($query->qualifyColumn('id'));
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function excerpt(int $limit = 160): string
    {
        $summary = trim((string) $this->summary);

        return Str::limit($summary !== '' ? $summary : (string) $this->search_text, $limit);
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count((string) $this->search_text) / 200));
    }

    public function serviceLabel(): string
    {
        $service = $this->service;

        return __("knowledge_base::ui.services.{$service}");
    }

    public function statusLabel(): string
    {
        $status = $this->status;

        return __("knowledge_base::ui.statuses.{$status}");
    }
}
