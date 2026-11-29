@component('mail.brand.message')
{{ __('mail.profile.linked.greeting', ['name' => $name]) }}

{{ __('mail.profile.linked.intro', ['profile' => $profileName]) }}

{{ __('mail.profile.linked.data_moved') }}

{{ __('mail.profile.linked.unexpected') }}

@component('mail::button', ['url' => $contactUrl])
{{ __('mail.profile.linked.action') }}
@endcomponent

{{ __('mail.profile.linked.outro') }}
@endcomponent