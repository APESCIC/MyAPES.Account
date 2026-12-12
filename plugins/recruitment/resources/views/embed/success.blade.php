<x-recruitment::embed.layout :theme-skin="$themeSkin" :theme-mode="$themeMode" :title="$form->name">
    <h1>{{ __('recruitment::embed.success_heading') }}</h1>
    <p role="status">{{ $confirmationText ?: __('recruitment::embed.success_body') }}</p>
</x-recruitment::embed.layout>
