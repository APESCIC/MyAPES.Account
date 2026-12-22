<x-forms.embed-layout :parent-origin="$parentOrigin ?? null" :theme-skin="$themeSkin" :theme-mode="$themeMode" :title="$form->name">
    @if ($preview)
        <p role="status" data-embed-preview-banner>{{ __('forms.custom.preview_banner') }}</p>
    @endif
    <h1>{{ $form->name }}</h1>
    <p>{{ $confirmationText ?: __('forms.custom.thanks') }}</p>
</x-forms.embed-layout>
