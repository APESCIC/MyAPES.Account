<?php

namespace Plugins\Tickets\Models;

use App\Core\Accounts\ClientRecords\ArchivableClientRecord;
use App\Core\Accounts\User;
use App\Core\Attachments\HasSupportAttachments;
use App\Core\Attachments\SupportAttachment;
use App\Core\Content\SanitisedHtml;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Plugins\Tickets\TicketsArea;

#[Fillable([
    'sub_core_key',
    'user_id',
    'pending_owner_user_id',
    'guest_name',
    'guest_email',
    'guest_email_verified_at',
    'embed_form_id',
    'staff_notified_at',
    'guest_consent_method',
    'guest_consent_policy_version',
    'guest_consented_at',
    'embed_source_origin',
    'embed_source_website',
    'guest_confirm_token_hash',
    'guest_confirm_expires_at',
    'assigned_to',
    'service_area',
    'sub_category',
    'affected_website_key',
    'subject',
    'priority',
    'status',
    'description',
    'closed_at',
])]
class SupportTicket extends Model implements HasSupportAttachments
{
    use ArchivableClientRecord;

    public const SUB_CORE_APES_CIC = 'apes-cic';

    /** @var array<string, mixed> */
    protected $attributes = [
        'sub_core_key' => self::SUB_CORE_APES_CIC,
    ];

    public function scopeForSubCore(Builder $query, string $subCoreKey): Builder
    {
        return $query->where('sub_core_key', $subCoreKey);
    }

    public function scopeVisibleTo(
        Builder $query,
        User $user,
        string $subCoreKey = self::SUB_CORE_APES_CIC,
    ): Builder {
        $prefix = "{$subCoreKey}.tickets.";

        if ($user->can($prefix.'view-all')) {
            return $query;
        }

        if ($user->can($prefix.'view-own')) {
            return $query->where('user_id', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }

    protected function casts(): array
    {
        return [
            'description' => SanitisedHtml::class,
            'closed_at' => 'datetime',
            'guest_email_verified_at' => 'datetime',
            'staff_notified_at' => 'datetime',
            'guest_consented_at' => 'datetime',
            'guest_confirm_expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportTicketMessage::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(SupportAttachment::class, 'attachable');
    }

    public function attachmentPermissionPrefix(): string
    {
        return "{$this->sub_core_key}.tickets.";
    }

    public function attachmentOwnerId(): ?int
    {
        return $this->user_id === null ? null : (int) $this->user_id;
    }

    public function attachmentRecordUrl(): ?string
    {
        return route(TicketsArea::forModule((string) $this->sub_core_key)->showRouteName(), $this);
    }

    public function embedForm(): BelongsTo
    {
        return $this->belongsTo(TicketEmbedForm::class, 'embed_form_id')->withTrashed();
    }

    public function embedFormDisplayName(): ?string
    {
        if ($this->embed_form_id === null) {
            return null;
        }

        $form = $this->relationLoaded('embedForm') ? $this->embedForm : $this->embedForm()->first();

        if ($form === null) {
            return __('tickets::forms.deleted_copy');
        }

        if ($form->trashed()) {
            return __('tickets::forms.deleted_copy_named', ['name' => $form->name]);
        }

        return $form->name;
    }
}
