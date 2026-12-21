<?php

namespace App\Core\Forms;

use App\Core\Accounts\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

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
            type: FormDefinition::TYPE_SYSTEM,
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
            type: FormDefinition::TYPE_BOOKINGS,
            publicUrl: route('bookings.index'),
            status: FormDefinition::STATUS_LIVE,
            external: true,
            isDefault: true,
        ));

        $registry->register('custom.contact-us', static function (): FormDefinition {
            $form = Schema::hasTable('custom_forms')
                ? CustomForm::query()->where('is_default', true)->orderBy('id')->first()
                : null;

            return new FormDefinition(
                key: 'custom.contact-us',
                name: $form?->name ?? 'Contact us',
                type: FormDefinition::TYPE_CUSTOM,
                publicUrl: $form !== null && $form->status === CustomForm::STATUS_LIVE
                    ? route('custom-forms.show', $form->public_key)
                    : null,
                status: $form?->status ?? FormDefinition::STATUS_LIVE,
                submissionsCount: static fn (): ?int => $form === null || ! Schema::hasTable('custom_form_submissions')
                    ? 0
                    : $form->submissions()->where('submitted_at', '>=', Carbon::now()->subDays(30))->count(),
                embeddable: $form !== null,
                isDefault: true,
            );
        });

        $registry->contribute(static function (): array {
            if (! Schema::hasTable('custom_forms')) {
                return [];
            }

            return CustomForm::query()
                ->where('is_default', false)
                ->orderBy('name')
                ->get()
                ->map(static function (CustomForm $form): FormDefinition {
                    $bookings = $form->form_type === CustomForm::TYPE_BOOKINGS;

                    return new FormDefinition(
                        key: 'custom.form.'.$form->id,
                        name: $form->name,
                        type: $bookings ? FormDefinition::TYPE_BOOKINGS : FormDefinition::TYPE_CUSTOM,
                        publicUrl: $bookings
                            ? route('bookings.index')
                            : ($form->status === CustomForm::STATUS_LIVE ? route('custom-forms.show', $form->public_key) : null),
                        status: $form->status,
                        embeddable: ! $bookings,
                        external: $bookings,
                        submissionsCount: static fn (): int => Schema::hasTable('custom_form_submissions')
                            ? $form->submissions()->where('submitted_at', '>=', Carbon::now()->subDays(30))->count()
                            : 0,
                    );
                })
                ->all();
        });
    }
}
