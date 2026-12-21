<?php

namespace App\Core\Forms;

use App\Core\Embed\Contracts\EmbeddableForm;
use App\Core\Embed\OriginNormaliser;
use App\Support\Theme\EmbedTheme;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'form_type',
    'service',
    'status',
    'is_default',
    'public_key',
    'confirmation_text',
    'consent_text',
    'created_by',
    'allowed_origins',
    'theme_skin',
    'theme_mode',
    'spam_score_threshold',
    'honeypot_enabled',
    'min_fill_enabled',
    'privacy_notice_url',
    'policy_version',
])]
class CustomForm extends Model implements EmbeddableForm
{
    use SoftDeletes;

    public const STATUS_LIVE = 'live';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_DRAFT = 'draft';

    public const TYPE_CUSTOM = 'custom';

    public const TYPE_BOOKINGS = 'bookings';

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'allowed_origins' => 'array',
            'spam_score_threshold' => 'float',
            'honeypot_enabled' => 'boolean',
            'min_fill_enabled' => 'boolean',
        ];
    }

    public function registryKey(): string
    {
        return $this->is_default ? 'custom.contact-us' : 'custom.form.'.$this->getKey();
    }

    public function fields(): HasMany
    {
        return $this->hasMany(CustomFormField::class)->orderBy('sort_order')->orderBy('id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(CustomFormSubmission::class);
    }

    public function isPubliclyOpen(): bool
    {
        return $this->status === self::STATUS_LIVE && $this->form_type !== self::TYPE_BOOKINGS;
    }

    public function isEmbeddable(): bool
    {
        return $this->form_type !== self::TYPE_BOOKINGS;
    }

    public static function newPublicKey(): string
    {
        return 'cf_'.Str::lower(Str::random(40));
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
        return $this->isPubliclyOpen();
    }

    public function embeddingIsEnabled(): bool
    {
        return $this->isEmbeddable();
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

    public function rotateCredentials(): void
    {
        $this->forceFill([
            'public_key' => self::newPublicKey(),
        ])->save();
    }

    /**
     * @return list<string>
     */
    public function normalisedOrigins(): array
    {
        return collect($this->allowed_origins ?? [])
            ->map(static fn (mixed $origin): string => OriginNormaliser::normalise((string) $origin))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function allowsOrigin(?string $origin): bool
    {
        $origin = OriginNormaliser::normalise((string) $origin);

        return $origin !== '' && in_array($origin, $this->normalisedOrigins(), true);
    }

    /**
     * @return list<string>
     */
    public function frameAncestorsSources(): array
    {
        return $this->normalisedOrigins();
    }
}
