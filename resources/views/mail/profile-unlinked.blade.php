@component('mail.brand.message')
{{ __('mail.profile.unlinked.greeting', ['name' => $name]) }}

{{ __('mail.profile.unlinked.intro', ['profile' => $profileName]) }}

{{ __('mail.profile.unlinked.data_restored') }}

{{ __('mail.profile.unlinked.unexpected') }}

@component('mail::button', ['url' => $contactUrl])
{{ __('mail.profile.unlinked.action') }}
@endcomponent

{{ __('mail.profile.unlinked.outro') }}
@endcomponent