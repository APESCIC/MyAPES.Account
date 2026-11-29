<?php

namespace App\Core\Accounts;

use Illuminate\Database\Eloquent\Attributes\Cast;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable([
    'account_user_id',
    'profile_user_id',
    'linked_by',
    'linked_at',
    'snapshot',
    'unlinked_at',
    'unlink_reason',
    'unlinked_by',
])]
class ProfileLink extends Model
{
    public const UNLINK_WINDOW_DAYS = 30;

    #[Cast]
    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'linked_at' => 'datetime',
            'unlinked_at' => 'datetime',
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

    public function linkedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'linked_by');
    }

    public function unlinkedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'unlinked_by');
    }

    public function isOpen(): bool
    {
        return $this->unlinked_at === null;
    }

    public function canUnlink(?Carbon $at = null): bool
    {
        $at ??= now();

        return $this->isOpen()
            && $this->linked_at !== null
            && $this->linked_at->gt($at->copy()->subDays(self::UNLINK_WINDOW_DAYS));
    }
}
