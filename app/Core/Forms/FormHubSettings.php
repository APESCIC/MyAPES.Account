<?php

namespace App\Core\Forms;

use Illuminate\Database\Eloquent\Model;

#[\Illuminate\Database\Eloquent\Attributes\Fillable([
    'form_key',
    'status',
    'spam_score_threshold',
    'honeypot_enabled',
    'min_fill_enabled',
    'consent_text',
    'privacy_notice_url',
    'policy_version',
])]
class FormHubSettings extends Model
{
    protected $primaryKey = 'form_key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'spam_score_threshold' => 'float',
            'honeypot_enabled' => 'boolean',
            'min_fill_enabled' => 'boolean',
        ];
    }
}