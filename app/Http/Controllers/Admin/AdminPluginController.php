<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\ModuleRegistry;
use App\Core\Forms\FormRegistry;
use App\Core\PluginExtensions\PluginExtensionDefinition;
use App\Core\PluginExtensions\PluginExtensionRegistry;
use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubListService;
use App\Services\AdminAnalyticsAggregator;
use App\Services\PluginAdministrationCatalogue;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Per-plugin detail in Admin (#1095) and plugin-scoped forms lists (#1101).
 */
final class AdminPluginController extends Controller
{
    public function show(
        Request $request,
        string $plugin,
        ModuleRegistry $registry,
        PluginAdministrationCatalogue $catalogue,
        PluginExtensionRegistry $extensions,
        AdminAnalyticsAggregator $analytics,
    ): View {
        abort_unless(
            collect($registry->modules())->contains(static fn ($definition): bool => $definition->key === $plugin),
            404,
        );

        $pluginRow = collect($catalogue->byPlugin()['plugins'])
            ->first(static fn (array $row): bool => $row['definition']->key === $plugin);
        abort_if($pluginRow === null, 404);

        $range = $analytics->normalizeRange($request->query('range'));
        $dashboard = $analytics->dashboard($range);
        $alerts = array_values(array_filter(
            $dashboard['module_alerts_action'],
            static fn (array $alert): bool => self::alertMatchesPlugin($alert['key'], $plugin),
        ));

        $visibleExtensions = $extensions->visibleForHost($plugin);
        $hasShippedFormSet = collect($visibleExtensions)->contains(
            static fn (PluginExtensionDefinition $extension): bool => $extension->kind === PluginExtensionDefinition::KIND_FORM_SET
                && $extension->shipped,
        );

        return view('admin.plugins.show', [
            'plugin' => $pluginRow,
            'extensions' => $visibleExtensions,
            'alerts' => $alerts,
            'subCores' => $catalogue->byPlugin()['subCores'],
            'hasShippedFormSet' => $hasShippedFormSet,
        ]);
    }

    public function forms(
        Request $request,
        string $plugin,
        ModuleRegistry $registry,
        PluginAdministrationCatalogue $catalogue,
        FormRegistry $forms,
        FormHubListService $list,
        PluginExtensionRegistry $extensions,
    ): View {
        abort_unless(
            collect($registry->modules())->contains(static fn ($definition): bool => $definition->key === $plugin),
            404,
        );

        $pluginRow = collect($catalogue->byPlugin()['plugins'])
            ->first(static fn (array $row): bool => $row['definition']->key === $plugin);
        abort_if($pluginRow === null, 404);

        $hasShippedFormSet = collect($extensions->forHost($plugin))->contains(
            static fn (PluginExtensionDefinition $extension): bool => $extension->kind === PluginExtensionDefinition::KIND_FORM_SET
                && $extension->shipped,
        );
        abort_unless($hasShippedFormSet, 404);

        return view('admin.plugins.forms', [
            'plugin' => $pluginRow,
            'forms' => $list->filtered($forms, $request->user(), ownerPlugin: $plugin),
        ]);
    }

    private static function alertMatchesPlugin(string $instanceKey, string $pluginSlug): bool
    {
        $parts = explode(':', $instanceKey, 2);

        return ($parts[1] ?? null) === $pluginSlug;
    }
}
