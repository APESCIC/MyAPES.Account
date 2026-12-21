<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\Extensions\Models\ModuleInstallation;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormRegistry;
use App\Core\PluginExtensions\PluginExtensionRegistry;
use App\Services\AdminSearchCatalogue;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Core registration and external Bookings stay in the Forms hub (#1104).
 */
class CoreExternalFormsHubTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
    }

    public function test_both_forms_are_in_the_registry_and_on_admin_forms_index(): void
    {
        $byKey = collect(app(FormRegistry::class)->all())->keyBy(static fn (FormDefinition $form): string => $form->key);

        $register = $byKey->get('core.register');
        $bookings = $byKey->get('core.bookings');

        $this->assertNotNull($register);
        $this->assertNotNull($bookings);
        $this->assertSame(FormDefinition::TYPE_SYSTEM, $register->type);
        $this->assertSame(FormDefinition::TYPE_BOOKINGS, $bookings->type);
        $this->assertNull($register->ownerModule);
        $this->assertNull($register->ownerPlugin);
        $this->assertNull($bookings->ownerModule);
        $this->assertNull($bookings->ownerPlugin);
        $this->assertFalse($bookings->embeddable);
        $this->assertTrue($bookings->external);

        $index = $this->actingAs($this->admin)
            ->get(route('admin.forms.index'));

        $index->assertOk()
            ->assertSeeText(__('forms.core.register'))
            ->assertSeeText(__('forms.core.bookings'))
            ->assertSeeText(__('admin.forms.intro'));

        $this->assertMatchesRegularExpression(
            '/<option value="core"\s*>'.preg_quote(__('admin.forms.owner_core'), '/').'<\/option>/',
            $index->getContent(),
        );

        $this->assertHubRowLabels($index->getContent(), 'core.register', FormDefinition::TYPE_SYSTEM, __('admin.forms.owner_core'));
        $this->assertHubRowLabels($index->getContent(), 'core.bookings', FormDefinition::TYPE_BOOKINGS, __('admin.forms.owner_core'));
    }

    public function test_show_pages_use_system_and_bookings_labels(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', 'core.register'))
            ->assertOk()
            ->assertSeeText(__('forms.core.register'))
            ->assertSeeInOrder([
                __('admin.forms.columns.type'),
                __('admin.forms.types.system'),
                __('admin.forms.columns.owner'),
                __('admin.forms.owner_core'),
            ]);

        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', 'core.bookings'))
            ->assertOk()
            ->assertSeeText(__('forms.core.bookings'))
            ->assertSeeInOrder([
                __('admin.forms.columns.type'),
                __('admin.forms.types.bookings'),
                __('admin.forms.columns.owner'),
                __('admin.forms.owner_core'),
                __('admin.forms.embedding.external'),
            ])
            ->assertSeeText(__('admin.forms.show.external_only'));
    }

    public function test_catalogue_and_hub_copy_does_not_call_them_plugin_extensions(): void
    {
        $this->assertSame('System form', __('admin.forms.types.system'));
        $this->assertSame('Bookings form', __('admin.forms.types.bookings'));
        $this->assertSame('Core', __('admin.forms.owner_core'));

        foreach ([
            __('admin.forms.intro'),
            __('admin.catalogue.core_intro'),
            __('admin.search.sections.forms'),
        ] as $copy) {
            $this->assertDoesNotMatchRegularExpression(
                '/\b(registration|bookings|create a myapes account|book an appointment)\b[^.]{0,80}\b(?:is|are) (?:a |an )?(?:plugin |form-set )/i',
                $copy,
            );
            $this->assertStringNotContainsString('plugin form-set', mb_strtolower($copy));
        }

        $this->assertStringContainsString('stays in Core', __('admin.forms.intro'));
        $this->assertStringContainsString('external form', __('admin.forms.intro'));
        $this->assertStringContainsString('not plugin extensions', __('admin.forms.intro'));
        $this->assertStringContainsString('not as plugin extensions', __('admin.catalogue.core_intro'));
        $this->assertStringContainsString('not a plugin extension', __('admin.search.sections.forms'));

        $extensions = app(PluginExtensionRegistry::class);
        $this->assertFalse($extensions->has('core.register'));
        $this->assertFalse($extensions->has('core.bookings'));

        foreach ($extensions->all() as $extension) {
            $blob = mb_strtolower($extension->key.' '.$extension->name.' '.($extension->description ?? ''));
            $this->assertStringNotContainsString('core.register', $blob);
            $this->assertStringNotContainsString('core.bookings', $blob);
            $this->assertStringNotContainsString('create a myapes account', $blob);
            $this->assertStringNotContainsString('book an appointment', $blob);
        }

        $this->actingAs($this->admin);
        $catalogue = app(AdminSearchCatalogue::class)->entriesFor($this->admin);
        $forms = collect($catalogue)->firstWhere('id', 'admin.forms');
        $this->assertNotNull($forms);
        $this->assertStringContainsString('not a plugin extension', $forms['description']);

        $this->get(route('admin.catalogue.show', ['tab' => 'core']))
            ->assertOk()
            ->assertSeeText('not as plugin extensions');

        $this->get(route('admin.catalogue.show', ['tab' => 'extensions']))
            ->assertOk()
            ->assertDontSee('core.register', false)
            ->assertDontSee('core.bookings', false)
            ->assertDontSeeText(__('forms.core.register'))
            ->assertDontSeeText(__('forms.core.bookings'));

        $this->get(route('admin.plugins.forms.index', 'recruitment'))
            ->assertOk()
            ->assertDontSeeText(__('forms.core.register'))
            ->assertDontSeeText(__('forms.core.bookings'));

        $this->get(route('admin.plugins.forms.index', 'tickets'))
            ->assertOk()
            ->assertDontSeeText(__('forms.core.register'))
            ->assertDontSeeText(__('forms.core.bookings'));
    }

    public function test_core_forms_remain_when_plugin_form_sets_are_disabled(): void
    {
        ModuleInstallation::query()
            ->whereIn('module_key', ['recruitment', 'tickets'])
            ->update([
                'enabled' => false,
                'disabled_at' => now(),
                'updated_at' => now(),
            ]);

        $registry = app(FormRegistry::class);
        $this->assertNotNull($registry->find('core.register'));
        $this->assertNotNull($registry->find('core.bookings'));
        $this->assertNull($registry->find('recruitment.job-application'));
        $this->assertNull($registry->find('tickets.open-a-ticket'));

        $index = $this->actingAs($this->admin)
            ->get(route('admin.forms.index'));

        $index->assertOk()
            ->assertSeeText(__('forms.core.register'))
            ->assertSeeText(__('forms.core.bookings'));

        $this->assertHubRowLabels($index->getContent(), 'core.register', FormDefinition::TYPE_SYSTEM, __('admin.forms.owner_core'));
        $this->assertHubRowLabels($index->getContent(), 'core.bookings', FormDefinition::TYPE_BOOKINGS, __('admin.forms.owner_core'));
    }

    private function assertHubRowLabels(string $html, string $key, string $type, string $owner): void
    {
        if (preg_match('/<tr data-form-key="'.preg_quote($key, '/').'"[\s\S]*?<\/tr>/', $html, $row) !== 1) {
            $this->fail('Missing hub row for '.$key);
        }

        $rowText = html_entity_decode(strip_tags($row[0]));
        $this->assertStringContainsString(__('admin.forms.types.'.$type), $rowText);
        $this->assertStringContainsString($owner, $rowText);

        $lower = mb_strtolower($rowText);
        $this->assertStringNotContainsString('plugin extension', $lower);
        $this->assertStringNotContainsString('form-set', $lower);
    }
}
