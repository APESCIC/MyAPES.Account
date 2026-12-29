@component('mail.brand.message')
{{ __('tickets::public.mail.welcome.greeting', ['name' => $name]) }}

{{ __('tickets::public.mail.welcome.intro', ['reference' => $reference]) }}

{{ __('tickets::public.mail.welcome.username_label') }}: **{{ $username }}**

{{ __('tickets::public.mail.welcome.password_label') }}: <strong>{!! $temporaryPassword !!}</strong>

{{ __('tickets::public.mail.welcome.expiry', ['hours' => $ttlHours]) }}

{{ __('tickets::public.mail.welcome.forced_change') }}

@component('mail::button', ['url' => $loginUrl])
{{ __('tickets::public.mail.welcome.action') }}
@endcomponent

{{ __('tickets::public.mail.welcome.support', ['contact' => $supportContact]) }}

{{ __('tickets::public.mail.welcome.privacy', ['url' => $privacyUrl]) }}

@slot('subcopy')
{{ __('tickets::public.mail.welcome.subcopy', ['url' => $loginUrl]) }}
@endslot
@endcomponent
