@props([
    'variant' => 'default',
    'idPrefix' => 'theme-switcher',
    'appearance' => null,
])

@php
    use App\Support\Theme\ThemeRegistry;

    $appearance ??= ['skin' => 'glassy', 'mode' => 'system', 'calm' => false];
    $skins = ThemeRegistry::skins();
    $modes = ThemeRegistry::modes();
    $currentSkin = $appearance['skin'] ?? ThemeRegistry::defaultSkin();
    $currentMode = ThemeRegistry::normaliseMode($appearance['mode'] ?? null);
    $currentCalm = (bool) ($appearance['calm'] ?? false);
    $nameSuffix = $idPrefix;
    $boxed = in_array($variant, ['menu', 'profile'], true);
@endphp

<div
    {{ $attributes->class([
        'theme-switcher',
        'theme-switcher--'.$variant,
        'sg-user-menu__appearance' => $boxed,
    ]) }}
    data-theme-switcher
    data-appearance-panel
    data-variant="{{ $variant }}"
    aria-labelledby="{{ $idPrefix }}-heading"
    @auth
        data-theme-preference-url="{{ route('account.theme-preference.store') }}"
        data-csrf-token="{{ csrf_token() }}"
    @endauth
>
    @if($variant === 'profile')
        <span class="sg-visually-hidden" id="{{ $idPrefix }}-heading">{{ __('workspace.theme.appearance_heading') }}</span>
        <p class="sg-user-menu__appearance-heading" aria-hidden="true">{{ __('workspace.theme.appearance_heading') }}</p>
    @elseif($variant === 'menu')
        <p id="{{ $idPrefix }}-heading" class="sg-user-menu__appearance-heading">{{ __('workspace.theme.appearance_heading') }}</p>
    @elseif($variant === 'footer')
        <p id="{{ $idPrefix }}-heading" class="theme-switcher__heading theme-switcher__heading--footer">{{ __('workspace.theme.footer_label') }}</p>
    @else
        <p id="{{ $idPrefix }}-heading" class="theme-switcher__heading">{{ __('workspace.theme.section') }}</p>
    @endif

    <fieldset class="sg-appearance-fieldset">
        <legend class="sg-visually-hidden">{{ __('workspace.theme.mode') }}</legend>
        <div class="sg-appearance-options" role="radiogroup" aria-label="{{ __('workspace.theme.mode') }}">
            @foreach($modes as $modeKey)
                <label class="sg-appearance-option">
                    <input
                        type="radio"
                        name="appearance-mode-{{ $nameSuffix }}"
                        value="{{ $modeKey }}"
                        data-appearance-mode-option
                        @checked($currentMode === $modeKey)
                    >
                    <span>
                        @if($modeKey === 'dark')
                            {{ __('workspace.theme.mode_dark') }}
                        @elseif($modeKey === 'system')
                            {{ __('workspace.theme.mode_system') }}
                        @else
                            {{ __('workspace.theme.mode_light') }}
                        @endif
                    </span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <fieldset class="sg-appearance-fieldset">
        <legend class="sg-visually-hidden">{{ __('workspace.theme.skin') }}</legend>
        <div class="sg-appearance-options" role="radiogroup" aria-label="{{ __('workspace.theme.skin') }}">
            @foreach($skins as $skinKey => $skinMeta)
                <label class="sg-appearance-option">
                    <input
                        type="radio"
                        name="appearance-skin-{{ $nameSuffix }}"
                        value="{{ $skinKey }}"
                        data-appearance-skin
                        @checked($currentSkin === $skinKey)
                    >
                    <span>{{ $skinKey === 'jungle' ? __('workspace.theme.skin_jungle') : __('workspace.theme.skin_glassy') }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <label class="sg-appearance-check">
        <input type="checkbox" data-appearance-calm @checked($currentCalm)>
        <span>{{ __('workspace.theme.calm') }}</span>
    </label>
</div>