<?php

namespace Plugins\LiveChat\Models;

use Illuminate\Database\Eloquent\Model;

class LiveChatSetting extends Model
{
    protected $table = 'live_chat_settings';

    protected $fillable = [
        'widget_enabled',
        'welcome_message',
        'offline_message',
        'opening_hours',
        'ask_name',
        'ask_email',
        'allowed_origins',
        'retention_months',
        'public_key',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'widget_enabled' => 'boolean',
            'ask_name' => 'boolean',
            'ask_email' => 'boolean',
            'opening_hours' => 'array',
            'allowed_origins' => 'array',
            'retention_months' => 'integer',
        ];
    }
}
