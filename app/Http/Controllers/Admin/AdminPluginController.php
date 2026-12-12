<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\ModuleRegistry;
use App\Core\PluginExtensions\PluginExtensionRegistry;
use App\Http\Controllers\Controller;
use App\Services\AdminAnalyticsAggregator;
use App\Services\PluginAdministrationCatalogue;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Per-plugin detail in Admin (#1095).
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

        return view('admin.plugins.show', [
            'plugin' => $pluginRow,
            'extensions' => $extensions->visibleForHost($plugin),
            'alerts' => $alerts,
            'subCores' => $catalogue->byPlugin()['subCores'],
        ]);
    }

    private static function alertMatchesPlugin(string $instanceKey, string $pluginSlug): bool
    {
        $parts = explode(':', $instanceKey, 2);

        return ($parts[1] ?? null) === $pluginSlug;
    }
}