<?php

namespace Tests\Feature\Forms;

use App\Core\Extensions\Models\ModuleInstallation;
use App\Core\Forms\FormRegistry;
use App\Core\PluginExtensions\PluginExtensionDefinition;
use App\Core\PluginExtensions\PluginExtensionRegistry;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Plugins\Recruitment\PluginExtensions\RecruitmentFormsExtension;
use Plugins\Tickets\PluginExtensions\TicketsFormsExtension;
use Tests\TestCase;

/**
 * Form-set Extension kind (#1100): ship Recruitment/Tickets forms and 404 when host disabled.
 */
class FormSetExtensionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
    }

    public function test_recruitment_and_tickets_forms_extensions_are_form_set_and_shipped(): void
    {
        $extensions = app(PluginExtensionRegistry::class);

        $recruitment = $extensions->get(RecruitmentFormsExtension::KEY);
        $this->assertSame(PluginExtensionDefinition::KIND_FORM_SET, $recruitment->kind);
        $this->assertTrue($recruitment->shipped);
        $this->assertSame('0.90.0', $recruitment->version);

        $tickets = $extensions->get(TicketsFormsExtension::KEY);
        $this->assertSame(PluginExtensionDefinition::KIND_FORM_SET, $tickets->kind);
        $this->assertTrue($tickets->shipped);
        $this->assertSame('0.90.0', $tickets->version);
    }

    public function test_disabling_recruitment_everywhere_hides_form_and_public_url_is_404(): void
    {
        $this->assertNotNull(app(FormRegistry::class)->find('recruitment.job-application'));

        ModuleInstallation::query()
            ->where('module_key', 'recruitment')
            ->update([
                'enabled' => false,
                'disabled_at' => now(),
                'updated_at' => now(),
            ]);

        $this->assertNull(app(FormRegistry::class)->find('recruitment.job-application'));
        $this->get(route('recruitment.index'))->assertNotFound();
    }

    public function test_disabling_tickets_everywhere_hides_form_and_public_url_is_404(): void
    {
        $this->assertNotNull(app(FormRegistry::class)->find('tickets.open-a-ticket'));

        ModuleInstallation::query()
            ->where('module_key', 'tickets')
            ->update([
                'enabled' => false,
                'disabled_at' => now(),
                'updated_at' => now(),
            ]);

        $this->assertNull(app(FormRegistry::class)->find('tickets.open-a-ticket'));
        $this->get(route('tickets.public.index'))->assertNotFound();
    }

    public function test_core_does_not_import_form_set_extension_classes(): void
    {
        $forbidden = [
            'Plugins\\Recruitment\\PluginExtensions\\RecruitmentFormsExtension',
            'Plugins\\Tickets\\PluginExtensions\\TicketsFormsExtension',
            'use Plugins\\Recruitment\\PluginExtensions\\RecruitmentFormsExtension',
            'use Plugins\\Tickets\\PluginExtensions\\TicketsFormsExtension',
        ];

        foreach (File::allFiles(app_path('Core')) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $source = (string) file_get_contents($file->getPathname());
            foreach ($forbidden as $needle) {
                $this->assertStringNotContainsString(
                    $needle,
                    $source,
                    sprintf('Core must not import form-set Extensions (%s in %s).', $needle, $file->getRelativePathname()),
                );
            }
        }
    }
}
