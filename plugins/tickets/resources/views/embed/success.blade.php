<x-tickets::embed.layout :parent-origin="$parentOrigin" :theme-skin="$themeSkin ?? 'glassy'" :theme-mode="$themeMode ?? 'match'">
    <x-critter name="rio" pose="welcome" class="brand-mascot" decorative />
    <h1 id="embed-result" tabindex="-1" role="status" aria-live="polite">{{ __('tickets::embed.success_heading') }}</h1>
    <p>{{ __('tickets::embed.success_body', ['reference' => '#'.$ticket->id]) }}</p>
    @if ($registrationOpen ?? false)
        <section class="ticket-register-note" aria-labelledby="embed-after-confirm" data-embed-after-confirm>
            <h2 id="embed-after-confirm">{{ __('tickets::embed.after_confirm_heading') }}</h2>
            <ul>
                <li>{{ __('tickets::embed.after_confirm_ticket') }}</li>
                <li>{{ __('tickets::embed.after_confirm_account') }}</li>
                <li>{{ __('tickets::embed.after_confirm_login') }}</li>
            </ul>
            <p>{{ __('tickets::embed.after_confirm_existing') }}</p>
        </section>
    @endif
    @if ($form->confirmation_text)
        <p>{{ $form->confirmation_text }}</p>
    @endif
    <div hidden data-embed-submitted data-reference="{{ '#'.$ticket->id }}"></div>
    @push('embed_events')
        var submitted = document.querySelector('[data-embed-submitted]');
        if (submitted) {
            post('submitted', { reference: submitted.getAttribute('data-reference') });
        }
        var result = document.getElementById('embed-result');
        if (result) result.focus();
    @endpush
</x-tickets::embed.layout>
