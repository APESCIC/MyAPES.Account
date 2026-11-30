<?php

namespace App\Core\Forms\Providers;

use App\Core\Forms\FormField;
use App\Core\Forms\FormHubDetailsProvider;

final class CoreRegisterFormDetailsProvider implements FormHubDetailsProvider
{
    public function supports(string $formKey): bool
    {
        return $formKey === 'core.register';
    }

    public function fields(string $formKey): array
    {
        return [
            new FormField('first_name', __('auth.register.first_name'), true),
            new FormField('last_name', __('auth.register.last_name'), true),
            new FormField('date_of_birth', __('auth.register.date_of_birth'), true),
            new FormField('email', __('auth.common.email'), true),
            new FormField('username', __('auth.common.username'), true),
            new FormField('password', __('auth.common.password'), true),
            new FormField('password_confirmation', __('auth.register.confirm_password'), true),
            new FormField('services[]', __('auth.register.services_legend'), true),
            new FormField('registration_consent', __('auth.register.consent_legend'), true),
        ];
    }
}