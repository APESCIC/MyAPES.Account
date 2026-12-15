<?php

namespace App\Core\Accounts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class CrmOrganisation extends Model
{
    protected $table = 'crm_organisations';

    protected $fillable = [
        'name',
        'slug',
        'notes',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $organisation): void {
            if ($organisation->slug === null || $organisation->slug === '') {
                $organisation->slug = Str::slug($organisation->name).'-'.Str::lower(Str::random(6));
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function people(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'crm_organisation_user')
            ->withPivot(['relationship', 'linked_by'])
            ->withTimestamps();
    }
}
