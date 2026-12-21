<x-forms.embed-layout :parent-origin="$parentOrigin ?? null" :theme-skin="$themeSkin" :theme-mode="$themeMode" :title="$form->name">
    @if ($preview)
        <p role="status" data-embed-preview-banner>{{ __('forms.custom.preview_banner') }}</p>
    @endif
    <h1>{{ $form->name }}</h1>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul>
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="post" action="{{ $storeUrl }}" class="stacked-form">
        @if ($preview)
            @csrf
            <input type="hidden" name="preview_token" value="{{ $token }}">
            <input type="hidden" name="theme_skin" value="{{ $themeSkin }}">
            <input type="hidden" name="theme_mode" value="{{ $themeMode }}">
        @else
            <input type="hidden" name="embed_token" value="{{ $token }}">
            <input type="hidden" name="embed_submit_token" value="{{ $submitToken ?? '' }}">
            <input type="hidden" name="parent_origin" value="{{ $parentOrigin }}">
        @endif
        <x-bot-protection form="custom" />
        @foreach ($fields as $field)
            @include('forms.partials.custom-field', ['field' => $field, 'preview' => $preview])
        @endforeach
        @if ($consent !== '')
            <label class="inline-check">
                <input type="checkbox" name="consent" value="1" @checked(old('consent')) @disabled($preview) @required(! $preview)>
                {{ $consent }}
            </label>
        @endif
        @unless ($preview)
            <div class="actions">
                <button type="submit">{{ __('forms.custom.submit') }}</button>
            </div>
        @endunless
    </form>
</x-forms.embed-layout>
