@component('mail.brand.message')
{{ __('tickets::public.mail.confirm.greeting', ['name' => $name]) }}

{{ __('tickets::public.mail.confirm.intro', ['reference' => $reference]) }}

{{ __('tickets::public.mail.confirm.subject_label') }}: **{{ $subject }}**

{{ __('tickets::public.mail.confirm.expiry', ['days' => $expiresDays]) }}

@component('mail::button', ['url' => $confirmUrl])
{{ __('tickets::public.mail.confirm.action') }}
@endcomponent

@slot('subcopy')
{{ __('tickets::public.mail.confirm.subcopy', ['url' => $confirmUrl]) }}
@endslot
@endcomponent
