<?php

namespace Plugins\Tickets\Models;

use App\Core\Accounts\User;
use App\Core\Embed\Contracts\EmbeddableForm;
use App\Core\Embed\OriginNormaliser;
use App\Support\Theme\EmbedTheme;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'public_key',
    'signing_secret',
    'is_active',
    'enabled_services',
    'allowed_origins',
    'spam_score_threshold',
    'honeypot_enabled',
    'min_fill_enabled',
    'status',
    'embedding_enabled',
    'hub_form_key',
    'theme_skin',
    'theme_mode',
    'confirmation_text',
    'consent_text',
    'privacy_notice_url',
    'policy_version',
    'created_by',
])]
class TicketEmbedForm extends Model implements EmbeddableForm
{
    use SoftDeletes;

    public const STATUS_LIVE = 'live';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_DRAFT = 'draft';

    public const DEFAULT_SERVICES = ['apes-cic', 'shelter-rescue', 'pet-care-clinic'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'embedding_enabled' => 'boolean',
            'enabled_services' => 'array',
            'allowed_origins' => 'array',
            'spam_score_threshold' => 'float',
            'honeypot_enabled' => 'boolean',
            'min_fill_enabled' => 'boolean',
        ];
    }

    public function getEmbedFormId(): int
    {
        return (int) $this->getKey();
    }

    public function getPublicKey(): string
    {
        return (string) $this->public_key;
    }

    public function acceptsSubmissions(): bool
    {
        return $this->embeddingIsEnabled() && $this->status === self::STATUS_LIVE;
    }

    /**
     * Embeddable ticket forms stay on. Pause hides them; the old switch is ignored.
     */
    public function embeddingIsEnabled(): bool
    {
        return true;
    }

    public static function openTicketEmbed(): ?self
    {
        if (! Schema::hasColumn('ticket_embed_forms', 'hub_form_key')) {
            return null;
        }

        return self::query()->where('hub_form_key', 'tickets.open-a-ticket')->first();
    }

    public static function syncOpenTicketStatus(string $status): void
    {
        $embed = self::openTicketEmbed();
        if ($embed === null || ! in_array($status, [self::STATUS_LIVE, self::STATUS_PAUSED], true)) {
            return;
        }

        $embed->status = $status;
        $embed->syncLegacyActive();
        $embed->save();
    }

    public function embedSkin(): string
    {
        $skin = (string) ($this->theme_skin ?? '');

        return EmbedTheme::hasSkin($skin) ? $skin : EmbedTheme::DEFAULT_SKIN;
    }

    public function embedMode(): string
    {
        $mode = (string) ($this->theme_mode ?? '');

        return EmbedTheme::hasMode($mode) ? $mode : EmbedTheme::DEFAULT_MODE;
    }

    public function syncLegacyActive(): void
    {
        $this->is_active = $this->status === self::STATUS_LIVE;
    }

    public function rotateCredentials(): void
    {
        $this->forceFill([
            'public_key' => self::newPublicKey(),
            'signing_secret' => self::newSigningSecret(),
        ])->save();
    }

    /**
     * @return Attribute<string, string>
     */
    protected function signingSecret(): Attribute
    {
        return Attribute::make(
            get: static function (?string $value): string {
                if ($value === null || $value === '') {
                    return '';
                }

                return Crypt::decryptString($value);
            },
            set: static fn (string $value): string => Crypt::encryptString($value),
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class, 'embed_form_id');
    }

    public static function newPublicKey(): string
    {
        return 'tef_'.Str::lower(Str::random(40));
    }

    public static function newSigningSecret(): string
    {
        return Str::random(64);
    }

    /**
     * @return list<string>
     */
    public function normalisedOrigins(): array
    {
        return collect($this->allowed_origins ?? [])
            ->map(static fn (mixed $origin): string => self::normaliseOrigin((string) $origin))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function allowsOrigin(?string $origin): bool
    {
        $origin = self::normaliseOrigin((string) $origin);

        return $origin !== '' && in_array($origin, $this->normalisedOrigins(), true);
    }

    public function allowsService(string $service): bool
    {
        return in_array($service, $this->enabled_services ?? [], true);
    }

    public static function normaliseOrigin(string $origin): string
    {
        return OriginNormaliser::normalise($origin);
    }

    /**
     * @return list<string>
     */
    public function frameAncestorsSources(): array
    {
        return $this->normalisedOrigins();
    }
}
