<?php

namespace App\Core\Accounts;

use Illuminate\Database\Eloquent\Attributes\Cast;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'account_user_id',
    'profile_user_id',
    'score',
    'strength',
    'matched_fields',
    'status',
    'reason',
    'reviewed_by',
    'reviewed_at',
])]
class ProfileMatchSuggestion extends Model
{
    public const STATUS_SUGGESTED = 'suggested';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    #[Cast]
    protected function casts(): array
    {
        return [
            'matched_fields' => 'array',
            'score' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function accountUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_user_id');
    }

    public function profileUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'profile_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_SUGGESTED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }
}
