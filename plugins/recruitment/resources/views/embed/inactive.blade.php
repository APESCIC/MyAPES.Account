<x-recruitment::embed.layout :theme-skin="$themeSkin" :theme-mode="$themeMode" :title="$form->name">
    <h1>{{ $form->name }}</h1>
    <p role="status">{{ __('recruitment::embed.inactive') }}</p>
</x-recruitment::embed.layout>
