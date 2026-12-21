<?php

namespace App\Core\Forms;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'custom_form_id',
    'type',
    'label',
    'name',
    'help_text',
    'required',
    'options',
    'sort_order',
])]
class CustomFormField extends Model
{
    public const TYPE_SHORT_TEXT = 'short_text';

    public const TYPE_LONG_MESSAGE = 'long_message';

    public const TYPE_EMAIL = 'email';

    public const TYPE_PHONE = 'phone';

    public const TYPE_SINGLE_CHOICE = 'single_choice';

    public const TYPE_MULTIPLE_CHOICE = 'multiple_choice';

    public const TYPE_CHECKBOX = 'checkbox';

    public const TYPE_DATE = 'date';

    /** @var list<string> */
    public const TYPES = [
        self::TYPE_SHORT_TEXT,
        self::TYPE_LONG_MESSAGE,
        self::TYPE_EMAIL,
        self::TYPE_PHONE,
        self::TYPE_SINGLE_CHOICE,
        self::TYPE_MULTIPLE_CHOICE,
        self::TYPE_CHECKBOX,
        self::TYPE_DATE,
    ];

    protected function casts(): array
    {
        return [
            'required' => 'boolean',
            'options' => 'array',
        ];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(CustomForm::class, 'custom_form_id');
    }

    public function isChoice(): bool
    {
        return in_array($this->type, [self::TYPE_SINGLE_CHOICE, self::TYPE_MULTIPLE_CHOICE], true);
    }
}
