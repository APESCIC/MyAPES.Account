<x-forms.embed-layout :theme-skin="$themeSkin ?? 'glassy'" :theme-mode="$themeMode ?? 'match'" :title="$form->name">
    <h1>{{ $form->name }}</h1>
    <p>{{ __('forms.custom.embed_denied') }}</p>
</x-forms.embed-layout>
