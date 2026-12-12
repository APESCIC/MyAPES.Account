<?php

namespace Tests\Feature\Platform;

use App\Core\Addons\AddonRegistry;
use App\Core\Integrations\CoreIntegrations;
use App\Core\PluginExtensions\PluginExtensionRegistry;
use App\Support\ArchitectureDependencyScanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Recruitment\PluginExtensions\RecruitmentFormsExtension;
use Tests\TestCase;

/**
 * Suite coverage for v0.89.0 platform catalogue (#1097).
 *
 * Detailed behaviour lives in AddonAndExtensionRegistryTest,
 * AddonPermissionAuditTest, ControlCentreCatalogueTest and architecture fixtures.
 */
class PlatformCatalogueCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_registries_enablement_permissions_and_ui_routes_are_wired(): void
    {
        $this->assertTrue(app(AddonRegistry::class)->has(CoreIntegrations::TINYMCE));
        $this->assertTrue(app(PluginExtensionRegistry::class)->has(RecruitmentFormsExtension::KEY));
        $this->assertFalse(app(PluginExtensionRegistry::class)->get(RecruitmentFormsExtension::KEY)->shipped);

        $this->assertTrue(\Illuminate\Support\Facades\Route::has('admin.catalogue.show'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('admin.plugins.show'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('admin.addons.enable'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('admin.addons.disable'));

        $scanner = new ArchitectureDependencyScanner;
        $this->assertNotSame([], $scanner->findIllegalExtensionImports(
            'recruitment',
            "<?php\nuse Plugins\\Tickets\\TicketsServiceProvider;\n",
        ));
    }

    public function test_help_does_not_call_a_plugin_an_add_on(): void
    {
        $help = file_get_contents(lang_path('en_GB/help.php'));
        $this->assertIsString($help);
        $this->assertStringContainsString('Add-on is an installable integration', $help);
        $this->assertStringContainsString('not a Plugin', $help);
        $this->assertStringNotContainsString('Plugins are also called add-ons', $help);
    }
}
