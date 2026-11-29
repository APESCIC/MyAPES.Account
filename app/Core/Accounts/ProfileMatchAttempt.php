<?php

namespace App\Core\Accounts;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'account_user_id',
    'ip_hash',
    'outcome',
])]
class ProfileMatchAttempt extends Model
{
    public const OUTCOME_EXACT = 'exact';

    public const OUTCOME_PARTIAL = 'partial';

    public const OUTCOME_NONE = 'none';

    public const OUTCOME_RATE_LIMITED = 'rate_limited';

    public const OUTCOME_SKIPPED = 'skipped';

    public $timestamps = false;

    protected static function booted(): void
    {
        static::creating(static function (self $attempt): void {
            if ($attempt->created_at === null) {
                $attempt->created_at = now();
            }
        });
    }

    public function accountUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_user_id');
    }
}
