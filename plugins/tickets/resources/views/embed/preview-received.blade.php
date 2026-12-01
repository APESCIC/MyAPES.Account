<x-tickets::embed.layout :theme-skin="$themeSkin" :theme-mode="$themeMode">
    <p role="status" data-embed-preview-banner>{{ __('tickets::embed.preview_banner') }}</p>
    <h1>{{ __('tickets::embed.preview_received_heading') }}</h1>
    <p>{{ __('tickets::embed.preview_received_body') }}</p>
    @if (filled($confirmationText))
        <p data-preview-confirmation>{{ $confirmationText }}</p>
    @endif
</x-tickets::embed.layout>
