<?php

namespace App\Core\Forms;

use App\Core\Accounts\User;
use Illuminate\Support\Carbon;

/**
 * Core-owned public forms for the Forms hub (#989, #1104).
 *
 * Registration is a Core account form. Bookings is external. Neither is a
 * plugin form-set extension.
 */
final class CoreFormRegistrations
{
    public static function register(FormRegistry $registry): void
    {
        $registry->register('core.register', static fn (): FormDefinition => new FormDefinition(
            key: 'core.register',
            name: __('forms.core.register'),
            type: FormDefinition::TYPE_ACCOUNT,
            publicUrl: route('public.register'),
            status: FormDefinition::STATUS_LIVE,
            submissionsUrl: route('admin.public-accounts.index'),
            submissionsCount: static fn (): int => User::query()
                ->where('created_at', '>=', Carbon::now()->subDays(30))
                ->whereDoesntHave('roles', static fn ($roles) => $roles->whereIn('name', [
                    User::ROLE_STAFF,
                    User::ROLE_ADMIN,
                    User::ROLE_VOLUNTEER,
                    User::ROLE_STUDENT,
                ]))
                ->count(),
        ));

        $registry->register('core.bookings', static fn (): FormDefinition => new FormDefinition(
            key: 'core.bookings',
            name: __('forms.core.bookings'),
            type: FormDefinition::TYPE_EXTERNAL,
            publicUrl: route('bookings.index'),
            status: FormDefinition::STATUS_LIVE,
            external: true,
        ));
    }
}
