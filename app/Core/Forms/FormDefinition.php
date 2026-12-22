<?php

namespace App\Core\Forms;

/**
 * A public or embeddable form contributed to the Forms hub (#988).
 *
 * Plugins and Core register these through {@see FormRegistry}. Core never
 * names a Module or Plugin class — only string owner keys.
 */
final readonly class FormDefinition
{
    public const STATUS_LIVE = 'live';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_DRAFT = 'draft';

    public const TYPE_TICKET = 'ticket';

    public const TYPE_BOOKINGS = 'bookings';

    public const TYPE_RECRUITMENT = 'recruitment';

    public const TYPE_CUSTOM = 'custom';

    public const TYPE_SYSTEM = 'system';

    /**
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_TICKET,
        self::TYPE_BOOKINGS,
        self::TYPE_RECRUITMENT,
        self::TYPE_CUSTOM,
        self::TYPE_SYSTEM,
    ];

    /**
     * @param  string  $key  Stable registry key (for example tickets.open-a-ticket)
     * @param  string  $name  Display name shown in Admin → Forms
     * @param  string  $type  One of the TYPE_* constants
     * @param  string|null  $ownerModule  Module slug, or null for Core-owned forms
     * @param  string|null  $ownerPlugin  Plugin slug, or null for Core-owned forms
     * @param  string|null  $publicUrl  Absolute or root-relative public URL
     * @param  string  $status  One of the STATUS_* constants
     * @param  string|null  $submissionsUrl  Admin URL for filtered submissions
     * @param  bool  $embeddable  Whether this form can be embedded on other sites
     * @param  bool  $external  External / read-only (for example Bookings)
     * @param  (\Closure(): ?int)|null  $submissionsCount  Submissions in the last 30 days
     * @param  bool  $isDefault  Ready-made starting form that can be paused but not deleted
     */
    public function __construct(
        public string $key,
        public string $name,
        public string $type,
        public ?string $ownerModule = null,
        public ?string $ownerPlugin = null,
        public ?string $publicUrl = null,
        public string $status = self::STATUS_LIVE,
        public ?string $submissionsUrl = null,
        public bool $embeddable = false,
        public bool $external = false,
        public ?\Closure $submissionsCount = null,
        public bool $isDefault = false,
    ) {}

    /**
     * Embedding column on the Forms list (#1148).
     */
    public function hubEmbeddingState(): string
    {
        if ($this->external || $this->type === self::TYPE_BOOKINGS) {
            return 'link';
        }

        if ($this->status === self::STATUS_PAUSED && $this->embeddable) {
            return 'paused';
        }

        if ($this->embeddable) {
            return 'ready';
        }

        return 'not_embeddable';
    }

    public function canCopyFromHub(): bool
    {
        return $this->key === 'tickets.open-a-ticket'
            || str_starts_with($this->key, 'tickets.embed.')
            || str_starts_with($this->key, 'recruitment.form.')
            || $this->key === 'custom.contact-us'
            || str_starts_with($this->key, 'custom.form.')
            || $this->key === 'core.bookings';
    }

    public function submissionsInLast30Days(): ?int
    {
        if ($this->submissionsCount === null) {
            return null;
        }

        return ($this->submissionsCount)();
    }
}
