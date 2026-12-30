<?php

namespace Plugins\LiveChat\Models;

use App\Core\Accounts\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveChatAgentPresence extends Model
{
    protected $table = 'live_chat_agent_presence';

    protected $fillable = [
        'user_id',
        'online',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'online' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
