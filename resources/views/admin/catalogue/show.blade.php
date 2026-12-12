@extends('layouts.app')

@section('title', __('admin.catalogue.title').' | MyAPES Account')

@section('content')
    <header class="page-heading">
        <div>
            <p class="eyebrow">{{ __('admin.nav.catalogue') }}</p>
            <h1>{{ __('admin.catalogue.title') }}</h1>
            <p>{{ __('admin.catalogue.intro') }}</p>
        </div>
    </header>

    <nav class="admin-subnav" aria-label="{{ __('admin.catalogue.title') }}">
        @foreach($tabs as $key => $label)
            <a href="{{ route('admin.catalogue.show', ['tab' => $key]) }}" @if($activeTab === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if($activeTab === 'core')
        <div class="panel">
            <h2>{{ __('admin.catalogue.tabs.core') }}</h2>
            <p class="muted">{{ __('admin.catalogue.core_intro') }}</p>
        </div>
    @endif

    @if($activeTab === 'modules')
        <div class="panel">
            <h2>{{ __('admin.catalogue.tabs.modules') }}</h2>
            <p class="muted">{{ __('admin.catalogue.modules_intro') }}</p>
            <p class="actions">
                <a href="{{ route('admin.organisation-modules.index') }}">{{ __('admin.catalogue.open_modules') }}</a>
            </p>
        </div>
    @endif

    @if($activeTab === 'plugins')
        <div class="panel">
            <h2>{{ __('admin.catalogue.tabs.plugins') }}</h2>
            <p class="muted">{{ __('admin.catalogue.plugins_intro') }}</p>
            <table>
                <thead>
                    <tr>
                        <th scope="col">{{ __('admin.plugins.admin_plugins') }}</th>
                        <th scope="col">{{ __('admin.catalogue.version') }}</th>
                        <th scope="col"></th>
                    </tr>
                </thead>
                <tbody>
                @foreach($pluginCatalogue['plugins'] as $pluginRow)
                    @php $pluginDef = $pluginRow['definition']; @endphp
                    <tr>
                        <th scope="row">
                            {{ $pluginDef->name }}
                            <br><small class="muted"><code>{{ $pluginDef->key }}</code></small>
                        </th>
                        <td>v{{ $pluginRow['manifest_version'] }}</td>
                        <td class="actions">
                            <a href="{{ route('admin.plugins.show', $pluginDef->key) }}">{{ __('admin.catalogue.view_plugin') }}</a>
                            ·
                            <a href="{{ route('admin.modules.index') }}#plugin-{{ $pluginDef->key }}">{{ __('admin.catalogue.open_plugins') }}</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if($activeTab === 'extensions')
        <div class="panel">
            <h2>{{ __('admin.catalogue.tabs.extensions') }}</h2>
            @if($extensionRows === [])
                <p class="muted">{{ __('admin.catalogue.extensions_empty') }}</p>
            @else
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('admin.catalogue.extension_name') }}</th>
                            <th scope="col">{{ __('admin.catalogue.host_plugin') }}</th>
                            <th scope="col">{{ __('admin.catalogue.extension_status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($extensionRows as $extension)
                        <tr>
                            <th scope="row">
                                {{ $extension->name }}
                                <br><small class="muted"><code>{{ $extension->key }}</code></small>
                            </th>
                            <td><code>{{ $extension->hostPlugin }}</code></td>
                            <td>
                                @if($extension->shipped)
                                    {{ __('admin.catalogue.extension_shipped') }}
                                @elseif($extension->notShippedUntil)
                                    {{ __('admin.catalogue.not_shipped_until', ['version' => $extension->notShippedUntil]) }}
                                @else
                                    {{ __('admin.catalogue.extension_planned') }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif

    @if($activeTab === 'addons')
        <div class="panel">
            <h2>{{ __('admin.catalogue.tabs.addons') }}</h2>
            @if($addons === [])
                <p class="muted">{{ __('admin.settings.integrations.empty') }}</p>
            @else
                <p class="actions">
                    <a href="{{ $integrationsUrl }}">{{ __('admin.catalogue.open_settings') }}</a>
                </p>
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('admin.catalogue.addon_name') }}</th>
                            <th scope="col">{{ __('admin.catalogue.addon_enabled') }}</th>
                            <th scope="col">{{ __('admin.catalogue.addon_health') }}</th>
                            <th scope="col"></th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($addons as $key => $integration)
                        @php
                            $nameKey = 'admin.settings.integrations.'.$key.'.name';
                            $name = __($nameKey);
                            $name = $name === $nameKey ? $key : $name;
                            $enabled = $addonRegistry->isEnabled($key);
                            $health = $addonRegistry->health($key);
                            $healthLabel = match ($health) {
                                \App\Core\Addons\AddonRegistry::HEALTH_HEALTHY => __('admin.catalogue.addons.health_healthy'),
                                \App\Core\Addons\AddonRegistry::HEALTH_UNHEALTHY => __('admin.catalogue.addons.health_unhealthy'),
                                default => __('admin.catalogue.addons.health_unknown'),
                            };
                        @endphp
                        <tr>
                            <th scope="row">{{ $name }}</th>
                            <td>{{ $enabled ? __('admin.plugins.enabled') : __('admin.plugins.disabled') }}</td>
                            <td>{{ $healthLabel }}</td>
                            <td>
                                @can('admin.addons.manage')
                                    @if($enabled)
                                        <form method="post" action="{{ route('admin.addons.disable', $key) }}" class="inline-form">
                                            @csrf
                                            <button type="submit" class="button button-secondary">{{ __('admin.catalogue.addons.disable') }}</button>
                                        </form>
                                    @else
                                        <form method="post" action="{{ route('admin.addons.enable', $key) }}" class="inline-form">
                                            @csrf
                                            <button type="submit" class="button button-secondary">{{ __('admin.catalogue.addons.enable') }}</button>
                                        </form>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif
@endsection