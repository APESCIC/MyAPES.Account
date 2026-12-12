<x-recruitment::embed.layout :theme-skin="$themeSkin" :theme-mode="$themeMode" :title="$form->name">
    <p role="status">{{ __('recruitment::embed.preview_banner') }}</p>
    <h1>{{ __('recruitment::embed.success_heading') }}</h1>
    <p>{{ $confirmationText ?: __('recruitment::embed.success_body') }}</p>
</x-recruitment::embed.layout>
