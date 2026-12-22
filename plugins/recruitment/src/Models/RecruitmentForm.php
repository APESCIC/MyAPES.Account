<?php

namespace Plugins\Recruitment\Models;

use App\Core\Accounts\User;
use App\Core\Embed\Contracts\EmbeddableForm;
use App\Core\Embed\OriginNormaliser;
use App\Support\PrivacyNotice;
use App\Support\Theme\EmbedTheme;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'kind',
    'public_key',
    'signing_secret',
    'status',
    'embedding_enabled',
    'allowed_origins',
    'spam_score_threshold',
    'honeypot_enabled',
    'min_fill_enabled',
    'consent_text',
    'privacy_notice_url',
    'policy_version',
    'confirmation_text',
    'theme_skin',
    'theme_mode',
    'created_by',
    'recruitment_role_id',
])]
class RecruitmentForm extends Model implements EmbeddableForm
{
    use SoftDeletes;

    public const KIND_VOLUNTEER = 'volunteer';

    public const STATUS_LIVE = 'live';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_DRAFT = 'draft';

    protected function casts(): array
    {
        return [
            'embedding_enabled' => 'boolean',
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

    public function registryKey(): string
    {
        return 'recruitment.form.'.$this->getKey();
    }

    public function acceptsSubmissions(): bool
    {
        return $this->embeddingIsEnabled() && $this->status === self::STATUS_LIVE;
    }

    /**
     * Embeddable volunteer forms stay on. Pause hides them; the old switch is ignored.
     */
    public function embeddingIsEnabled(): bool
    {
        return true;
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

    public function policyVersion(): string
    {
        $version = trim((string) ($this->policy_version ?? ''));

        return $version !== '' ? $version : (string) config('myapes.consent.policy_version');
    }

    public function consentWording(): string
    {
        $text = trim((string) ($this->consent_text ?? ''));

        return $text !== '' ? $text : (string) __('recruitment::embed.consent_default');
    }

    public function privacyNoticeUrl(): string
    {
        $url = trim((string) ($this->privacy_notice_url ?? ''));
        if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL) !== false) {
            return $url;
        }

        return PrivacyNotice::url();
    }

    public function publicUrl(): ?string
    {
        $role = $this->recruitmentRole;
        if ($this->status !== self::STATUS_LIVE || $role === null || ! $role->isOpen()) {
            return null;
        }

        return route('recruitment.show', $role);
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

    public function recruitmentRole(): BelongsTo
    {
        return $this->belongsTo(RecruitmentRole::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(RecruitmentApplication::class);
    }

    public static function liveForRole(RecruitmentRole $role): ?self
    {
        return self::query()
            ->where('recruitment_role_id', $role->id)
            ->where('status', self::STATUS_LIVE)
            ->latest('id')
            ->first();
    }

    public static function newPublicKey(): string
    {
        return 'ref_'.Str::lower(Str::random(40));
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
