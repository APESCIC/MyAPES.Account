<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormRegistry;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Five Forms hub types (#1149).
 */
class FormTypesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
    }

    public function test_every_listed_form_has_exactly_one_of_the_five_types(): void
    {
        TicketEmbedForm::query()->create([
            'name' => 'Website copy',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://example.org'],
        ]);

        $forms = app(FormRegistry::class)->all();
        $this->assertNotEmpty($forms);

        foreach ($forms as $form) {
            $this->assertContains($form->type, FormDefinition::TYPES, $form->key);
        }

        $html = $this->actingAs($this->admin)
            ->get(route('admin.forms.index'))
            ->assertOk()
            ->getContent();

        foreach (FormDefinition::TYPES as $type) {
            $this->assertStringContainsString('type='.$type, $html);
            $this->assertStringContainsString(__('admin.forms.types.'.$type), $html);
        }
    }

    public function test_type_filter_lists_the_five_types_and_filters(): void
    {
        $index = $this->actingAs($this->admin)
            ->get(route('admin.forms.index'))
            ->assertOk();

        $index->assertSee('data-forms-type-chips', false);
        foreach (FormDefinition::TYPES as $type) {
            $index->assertSee('type='.$type, false);
        }

        $this->actingAs($this->admin)
            ->get(route('admin.forms.index', ['type' => FormDefinition::TYPE_TICKET]))
            ->assertOk()
            ->assertSeeText('Open a ticket')
            ->assertDontSeeText('Book an appointment')
            ->assertDontSeeText('Create a MyAPES account');

        $this->actingAs($this->admin)
            ->get(route('admin.forms.index', ['type' => FormDefinition::TYPE_BOOKINGS]))
            ->assertOk()
            ->assertSeeText('Book an appointment')
            ->assertDontSeeText('Open a ticket');

        $this->actingAs($this->admin)
            ->get(route('admin.forms.index', ['type' => FormDefinition::TYPE_SYSTEM]))
            ->assertOk()
            ->assertDontSeeText('Create a MyAPES account')
            ->assertDontSeeText('Open a ticket');

        $this->actingAs($this->admin)
            ->get(route('admin.forms.index', ['type' => FormDefinition::TYPE_RECRUITMENT]))
            ->assertOk()
            ->assertSeeText(__('admin.forms.types.recruitment'))
            ->assertDontSeeText('Open a ticket');
    }

    public function test_existing_forms_are_mapped_to_the_five_types(): void
    {
        $embed = TicketEmbedForm::query()->create([
            'name' => 'Clinic copy',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://example.org'],
        ]);

        $byKey = collect(app(FormRegistry::class)->all())->keyBy(
            static fn (FormDefinition $form): string => $form->key,
        );

        $this->assertSame(FormDefinition::TYPE_TICKET, $byKey->get('tickets.open-a-ticket')?->type);
        $this->assertSame(FormDefinition::TYPE_TICKET, $byKey->get('tickets.embed.'.$embed->id)?->type);
        $this->assertSame(FormDefinition::TYPE_BOOKINGS, $byKey->get('core.bookings')?->type);
        $this->assertSame(FormDefinition::TYPE_RECRUITMENT, $byKey->get('recruitment.job-application')?->type);
        $this->assertSame(FormDefinition::TYPE_SYSTEM, $byKey->get('core.register')?->type);
    }

    public function test_there_is_no_contact_form_type(): void
    {
        $this->assertNotContains('contact', FormDefinition::TYPES);
        $this->assertNotContains('enquiry', FormDefinition::TYPES);
        $this->assertContains(FormDefinition::TYPE_CUSTOM, FormDefinition::TYPES);
        $this->assertFalse(defined(FormDefinition::class.'::TYPE_CONTACT'));
        $this->assertSame('Custom form', __('admin.forms.types.custom'));

        $this->actingAs($this->admin)
            ->get(route('admin.forms.index'))
            ->assertOk()
            ->assertDontSee('type=contact', false)
            ->assertDontSeeText('Contact form')
            ->assertDontSeeText('Enquiry form');
    }
}
