<?php

namespace App\Core\Forms;

/**
 * Core-owned public forms for the Forms hub (#989).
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
