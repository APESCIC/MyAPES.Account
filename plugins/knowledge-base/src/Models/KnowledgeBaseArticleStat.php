<?php

namespace Plugins\KnowledgeBase\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KnowledgeBaseArticleStat extends Model
{
    protected $fillable = [
        'date',
        'knowledge_base_article_id',
        'views',
        'helpful_yes',
        'helpful_no',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'views' => 'integer',
            'helpful_yes' => 'integer',
            'helpful_no' => 'integer',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(KnowledgeBaseArticle::class, 'knowledge_base_article_id');
    }
}