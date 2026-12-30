<?php

namespace Plugins\LiveChat\Models;

use App\Core\Embed\Contracts\EmbeddableForm;
use App\Core\Embed\OriginNormaliser;
use Illuminate\Database\Eloquent\Model;
use Plugins\LiveChat\Support\LiveChatSettings;

class LiveChatSetting extends Model implements EmbeddableForm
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

    public function getEmbedFormId(): int
    {
        return (int) $this->id;
    }

    public function getPublicKey(): string
    {
        return (string) $this->public_key;
    }

    public function acceptsSubmissions(): bool
    {
        return (bool) $this->widget_enabled;
    }

    public function allowsOrigin(?string $origin): bool
    {
        if ($origin === null || $origin === '') {
            return false;
        }

        return app(LiveChatSettings::class)->originAllowed(OriginNormaliser::normalise($origin));
    }

    /**
     * @return list<string>
     */
    public function frameAncestorsSources(): array
    {
        return app(LiveChatSettings::class)->frameAncestors();
    }
}
