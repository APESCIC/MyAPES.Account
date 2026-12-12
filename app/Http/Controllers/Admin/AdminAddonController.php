<?php

namespace App\Http\Controllers\Admin;

use App\Core\Addons\AddonRegistry;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Enable and disable Add-ons from the catalogue (#1096).
 *
 * Audits actor, package key and action only — never secrets or field values.
 */
class AdminAddonController extends Controller
{
    public function enable(Request $request, string $addon, AddonRegistry $addons, AuditLogger $audit): RedirectResponse
    {
        abort_unless($addons->has($addon), 404);

        $addons->enable($addon, (int) $request->user()->id);
        $audit->record('admin.addon.enabled', $request->user(), context: [
            'package' => $addon,
            'action' => 'enable',
        ]);

        return $this->back()->with('status', __('admin.catalogue.addons.enabled', ['name' => $this->name($addon)]));
    }

    public function disable(Request $request, string $addon, AddonRegistry $addons, AuditLogger $audit): RedirectResponse
    {
        abort_unless($addons->has($addon), 404);

        $addons->disable($addon, (int) $request->user()->id);
        $audit->record('admin.addon.disabled', $request->user(), context: [
            'package' => $addon,
            'action' => 'disable',
        ]);

        return $this->back()->with('status', __('admin.catalogue.addons.disabled', ['name' => $this->name($addon)]));
    }

    private function name(string $addon): string
    {
        $key = 'admin.settings.integrations.'.$addon.'.name';
        $label = __($key);

        return $label === $key ? $addon : $label;
    }

    private function back(): RedirectResponse
    {
        if (request()->headers->get('referer')) {
            return redirect()->back();
        }

        if (\Illuminate\Support\Facades\Route::has('admin.catalogue.show')) {
            return redirect()->route('admin.catalogue.show', ['tab' => 'addons']);
        }

        return redirect()->route('admin.settings.show', ['tab' => AdminSettingsController::TAB_INTEGRATIONS]);
    }
}
