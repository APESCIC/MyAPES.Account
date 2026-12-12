@extends('layouts.app')

@section('title', $plugin['definition']->name.' | '.__('admin.plugins.admin_plugins'))

@section('content')
    @php
        $pluginDef = $plugin['definition'];
        $hasShippedFormSet = $hasShippedFormSet ?? false;
        $formSetKind = \App\Core\PluginExtensions\PluginExtensionDefinition::KIND_FORM_SET;
        $alertLabels = [
            'disabled' => __('admin.overview.alert.disabled'),
            'incompatible' => __('admin.overview.alert.incompatible'),
            'code_not_shipped' => __('admin.overview.alert.code_not_shipped'),
            'active-records' => __('admin.overview.alert.active_records'),
        ];
    @endphp

    <header class="page-heading">
        <div>
            <p class="eyebrow">{{ __('admin.plugins.first_party_capability_registry') }}</p>
            <h1>{{ $pluginDef->name }}</h1>
            <p class="muted">
                <code>{{ $pluginDef->key }}</code>
                {{ __('admin.plugins.version_suffix', ['version' => $plugin['manifest_version']]) }}
            </p>
            @if($pluginDef->description)
                <p>{{ $pluginDef->description }}</p>
            @endif
        </div>
        <p class="actions">
            <a href="{{ route('admin.catalogue.show', ['tab' => 'plugins']) }}">{{ __('admin.catalogue.title') }}</a>
            {{ __('admin.plugins.action_separator') }}
            <a href="{{ route('admin.modules.index') }}#plugin-{{ $pluginDef->key }}">{{ __('admin.catalogue.open_plugins') }}</a>
            @if ($hasShippedFormSet)
                @can('forms.manage')
                    {{ __('admin.plugins.action_separator') }}
                    <a href="{{ route('admin.plugins.forms.index', $pluginDef->key) }}" data-plugin-manage-forms>{{ __('admin.plugins.manage_forms') }}</a>
                @endcan
            @endif
        </p>
    </header>

  @if($alerts !== [])
        <div class="panel">
            <h2>{{ __('admin.overview.plugin_alerts_needing_action') }}</h2>
            <ul>
                @foreach($alerts as $alert)
                    <li>
                        <strong>{{ $alertLabels[$alert['kind']] ?? $alert['kind'] }}</strong>
                        — {{ $alert['label'] }}: {{ $alert['reason'] }}
                        <a href="{{ $alert['fix_url'] }}">{{ $alert['fix_label'] }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="panel">
        <h2>{{ __('admin.plugins.enablement_heading') }}</h2>
        <ul class="module-registry__rows">
            @foreach($plugin['cells'] as $cell)
                @php
                    $subCore = $cell['sub_core'];
                    $definition = $cell['definition'];
                    $installation = $cell['installation'];
                    $shipped = $definition->isShipped();
                    $stateLabel = ! $shipped
                        ? $definition->codeStatus->label()
                        : ($installation
                            ? ($installation->enabled ? __('admin.plugins.enabled') : __('admin.plugins.disabled'))
                            : __('admin.plugins.available'));
                    $settingsDescriptor = $cell['settings'];
                @endphp
                <li class="module-registry__row module-registry__row--{{ $shipped ? 'shipped' : 'unavailable' }}">
                    <div class="module-registry__card-body">
                        <div class="module-registry__row-main">
                            <div class="module-registry__row-title">
                                <span class="module-registry__module-name">{{ $subCore->name }}</span>
                                <small><code>{{ $subCore->key }}</code></small>
                            </div>
                            <strong>{{ $stateLabel }}</strong>
                        </div>
                        @if($settingsDescriptor->supportsSettings)
                            @can($settingsDescriptor->viewPermission)
                                <p class="actions">
                                    <a href="{{ $settingsDescriptor->settingsUrl() }}">{{ $settingsDescriptor->navLabel }}</a>
                                </p>
                            @endcan
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="panel">
        <h2>{{ __('admin.plugins.extensions_heading') }}</h2>
        @if($extensions === [])
            <p class="muted">{{ __('admin.catalogue.extensions_empty') }}</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th scope="col">{{ __('admin.catalogue.extension_name') }}</th>
                        <th scope="col">{{ __('admin.catalogue.extension_status') }}</th>
                        <th scope="col">{{ __('admin.plugins.extension_actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($extensions as $extension)
                    <tr>
                        <th scope="row">
                            {{ $extension->name }}
                            <br><small class="muted"><code>{{ $extension->key }}</code></small>
                            @if($extension->description)
                                <br><span class="muted">{{ $extension->description }}</span>
                            @endif
                        </th>
                        <td>
                            @if($extension->shipped)
                                {{ __('admin.catalogue.extension_shipped') }}
                            @elseif($extension->notShippedUntil)
                                {{ __('admin.catalogue.not_shipped_until', ['version' => $extension->notShippedUntil]) }}
                            @else
                                {{ __('admin.catalogue.extension_planned') }}
                            @endif
                        </td>
                        <td>
                            @if ($extension->kind === $formSetKind && $extension->shipped)
                                @can('forms.manage')
                                    <a href="{{ route('admin.plugins.forms.index', $pluginDef->key) }}" data-extension-manage-forms="{{ $extension->key }}">{{ __('admin.plugins.manage_forms') }}</a>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection