<?php

namespace Plugins\Tickets\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'support_ticket_id',
    'token_hash',
    'pending_profile',
    'expires_at',
    'consumed_at',
])]
#[Hidden(['pending_profile'])]
class TicketEmbedVerification extends Model
{
    protected function casts(): array
    {
        return [
            'pending_profile' => 'encrypted:array',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'support_ticket_id');
    }

    public function isValid(): bool
    {
        return $this->consumed_at === null && $this->expires_at->isFuture();
    }
}
