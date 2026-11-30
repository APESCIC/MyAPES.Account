<?php

namespace Tests\Feature\Forms;

use App\Core\Extensions\Models\ModuleInstallation;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormRegistry;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Core FormRegistry for the Forms hub (#988).
 */
class FormRegistryTest extends TestCase
{
    use RefreshDatabase;

    private FormRegistry $registry;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->registry = app(FormRegistry::class);
    }

    public function test_registered_form_appears_and_disabling_plugin_hides_it(): void
    {
        $this->registry->register('example.consultations-intake', static fn (): FormDefinition => new FormDefinition(
            key: 'example.consultations-intake',
            name: 'Consultations intake',
            type: FormDefinition::TYPE_TICKET,
            ownerModule: 'pet-care-clinic',
            ownerPlugin: 'consultations',
            publicUrl: '/example',
            status: FormDefinition::STATUS_LIVE,
        ));

        $this->assertNotNull($this->registry->find('example.consultations-intake'));
        $this->assertTrue(
            collect($this->registry->all())->contains(
                static fn (FormDefinition $form): bool => $form->key === 'example.consultations-intake',
            ),
        );

        ModuleInstallation::query()
            ->where('sub_core_key', 'pet-care-clinic')
            ->where('module_key', 'consultations')
            ->update([
                'enabled' => false,
                'disabled_at' => now(),
                'updated_at' => now(),
            ]);

        $this->assertNull($this->registry->find('example.consultations-intake'));
        $this->assertFalse(
            collect($this->registry->all())->contains(
                static fn (FormDefinition $form): bool => $form->key === 'example.consultations-intake',
            ),
        );
    }

    public function test_core_owned_form_stays_visible_without_module_or_plugin(): void
    {
        $this->registry->register('core.example-register', static fn (): FormDefinition => new FormDefinition(
            key: 'core.example-register',
            name: 'Example register',
            type: FormDefinition::TYPE_ACCOUNT,
            publicUrl: '/register',
        ));

        $found = $this->registry->find('core.example-register');
        $this->assertNotNull($found);
        $this->assertNull($found->ownerModule);
        $this->assertNull($found->ownerPlugin);
    }
}
