<?php

namespace App\Core\Forms;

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
])]
class CustomForm extends Model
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

    public static function newPublicKey(): string
    {
        return 'cf_'.Str::lower(Str::random(40));
    }
}
