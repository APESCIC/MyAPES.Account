<?php

namespace App\Http\Controllers\Admin;

use App\Core\Addons\AddonRegistry;
use App\Core\PluginExtensions\PluginExtensionDefinition;
use App\Core\PluginExtensions\PluginExtensionRegistry;
use App\Http\Controllers\Controller;
use App\Services\PluginAdministrationCatalogue;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Unified platform catalogue (#1094).
 */
final class AdminCatalogueController extends Controller
{
    public const TABS = ['core', 'modules', 'plugins', 'extensions', 'addons'];

    public const DEFAULT_TAB = 'core';

    public function show(
        Request $request,
        PluginAdministrationCatalogue $plugins,
        PluginExtensionRegistry $extensions,
        AddonRegistry $addons,
    ): View {
        $tab = $this->normalizeTab($request->query('tab'));
        $canViewAddons = Gate::allows('admin.addons.view') || Gate::allows('admin.modules.view');

        return view('admin.catalogue.show', [
            'activeTab' => $tab,
            'tabs' => $this->tabLabels(),
            'pluginCatalogue' => $plugins->byPlugin(),
            'extensionRows' => $this->extensionRows($extensions),
            'addons' => $canViewAddons ? $addons->all() : [],
            'addonRegistry' => $addons,
            'canManageAddons' => Gate::allows('admin.addons.manage'),
            'integrationsUrl' => route('admin.settings.show', AdminSettingsController::TAB_INTEGRATIONS),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function tabLabels(): array
    {
        return [
            'core' => __('admin.catalogue.tabs.core'),
            'modules' => __('admin.catalogue.tabs.modules'),
            'plugins' => __('admin.catalogue.tabs.plugins'),
            'extensions' => __('admin.catalogue.tabs.extensions'),
            'addons' => __('admin.catalogue.tabs.addons'),
        ];
    }

    private function normalizeTab(mixed $tab): string
    {
        return is_string($tab) && in_array($tab, self::TABS, true)
            ? $tab
            : self::DEFAULT_TAB;
    }

    /**
     * @return list<PluginExtensionDefinition>
     */
    private function extensionRows(PluginExtensionRegistry $registry): array
    {
        $rows = [];
        foreach ($registry->all() as $extension) {
            if ($extension->shipped) {
                if ($registry->hostEnabledSomewhere($extension->hostPlugin)) {
                    $rows[] = $extension;
                }

                continue;
            }

            $rows[] = $extension;
        }

        usort(
            $rows,
            static fn (PluginExtensionDefinition $left, PluginExtensionDefinition $right): int => $left->key <=> $right->key,
        );

        return $rows;
    }
}