<?php

namespace Tests\Feature\Platform;

use App\Core\Addons\AddonRegistry;
use App\Core\Extensions\Models\ModuleInstallation;
use App\Core\Integrations\CoreIntegrations;
use App\Core\Integrations\Integration;
use App\Core\Integrations\IntegrationField;
use App\Core\Integrations\IntegrationRegistry;
use App\Core\PluginExtensions\PluginExtensionRegistry;
use App\Core\Settings\AppSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Core\PluginExtensions\PluginExtensionDefinition;
use Plugins\Recruitment\PluginExtensions\CatalogueFixtureExtension;
use Plugins\Recruitment\PluginExtensions\RecruitmentFormsExtension;
use Plugins\Tickets\PluginExtensions\TicketsFormsExtension;
use Tests\TestCase;

class AddonAndExtensionRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_addon_registry_lists_core_integrations_without_changing_settings_keys(): void
    {
        $addons = app(AddonRegistry::class);
        $integrations = app(IntegrationRegistry::class);

        $this->assertTrue($addons->has(CoreIntegrations::TINYMCE));
        $this->assertTrue($addons->has(CoreIntegrations::RECAPTCHA));
        $this->assertSame(
            $integrations->get(CoreIntegrations::TINYMCE)->group(),
            'integration_tinymce',
        );
        $this->assertSame(
            $integrations->get(CoreIntegrations::RECAPTCHA)->group(),
            'integration_recaptcha',
        );
    }

    public function test_addon_enablement_defaults_to_enabled_and_can_toggle(): void
    {
        $addons = app(AddonRegistry::class);

        $this->assertTrue($addons->isEnabled(CoreIntegrations::TINYMCE));

        $addons->disable(CoreIntegrations::TINYMCE);
        $this->assertFalse($addons->isEnabled(CoreIntegrations::TINYMCE));

        $addons->enable(CoreIntegrations::TINYMCE);
        $this->assertTrue($addons->isEnabled(CoreIntegrations::TINYMCE));
    }

    public function test_addon_health_uses_tester_without_logging_secrets(): void
    {
        $registry = app(IntegrationRegistry::class);
        $registry->register(new Integration(
            'health-fixture',
            [new IntegrationField('token', secret: true, default: 'not-a-real-secret-value')],
            static fn (): ?string => 'connection refused',
        ));

        $addons = app(AddonRegistry::class);
        $addons->defineEnablementSettings();

        $this->assertSame(AddonRegistry::HEALTH_UNKNOWN, $addons->health('health-fixture'));

        $error = $addons->test('health-fixture');
        $this->assertSame('connection refused', $error);
        $this->assertSame(AddonRegistry::HEALTH_UNHEALTHY, $addons->health('health-fixture'));
        $this->assertStringNotContainsString('not-a-real-secret', (string) $error);
    }

    public function test_recruitment_fixture_extension_is_hidden_when_recruitment_is_disabled_everywhere(): void
    {
        $extensions = app(PluginExtensionRegistry::class);

        $this->assertTrue($extensions->has(CatalogueFixtureExtension::KEY));
        $this->assertTrue($extensions->has(RecruitmentFormsExtension::KEY));

        ModuleInstallation::query()->create([
            'sub_core_key' => 'apes-cic',
            'module_key' => 'recruitment',
            'enabled' => true,
            'lock_version' => 1,
            'installed_at' => now(),
        ]);

        $this->assertNotEmpty($extensions->visibleForHost('recruitment'));
        $this->assertContains(
            CatalogueFixtureExtension::KEY,
            array_map(static fn ($e) => $e->key, $extensions->visible()),
        );

        ModuleInstallation::query()
            ->where('module_key', 'recruitment')
            ->update(['enabled' => false]);

        $this->assertSame([], $extensions->visibleForHost('recruitment'));
        $this->assertSame([], array_values(array_filter(
            $extensions->visible(),
            static fn ($e) => $e->hostPlugin === 'recruitment',
        )));
    }

    public function test_forms_extension_is_marked_not_shipped_until_v090(): void
    {
        $extensions = app(PluginExtensionRegistry::class);

        $recruitment = $extensions->get(RecruitmentFormsExtension::KEY);
        $this->assertTrue($recruitment->shipped);
        $this->assertSame(PluginExtensionDefinition::KIND_FORM_SET, $recruitment->kind);
        $this->assertSame('0.90.0', $recruitment->version);
        $this->assertNull($recruitment->notShippedUntil);

        $this->assertTrue($extensions->has(TicketsFormsExtension::KEY));
        $tickets = $extensions->get(TicketsFormsExtension::KEY);
        $this->assertTrue($tickets->shipped);
        $this->assertSame(PluginExtensionDefinition::KIND_FORM_SET, $tickets->kind);
        $this->assertSame('0.90.0', $tickets->version);
    }

    public function test_addon_enablement_settings_are_defined_on_app_settings(): void
    {
        app(AddonRegistry::class);
        $definitions = app(AppSettings::class)->definitions(AddonRegistry::ENABLEMENT_GROUP);

        $this->assertArrayHasKey('enabled_tinymce', $definitions);
        $this->assertArrayHasKey('enabled_recaptcha', $definitions);
    }
}
