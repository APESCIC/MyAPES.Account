<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\Forms\FormHubDetailsRegistry;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Tickets\Forms\OpenTicketFieldCatalogue;
use Tests\TestCase;

/**
 * Admin → Forms detail page and tabs (#991).
 */
class AdminFormsShowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
    }

    public function test_open_a_ticket_shows_standard_tabs_and_fields_match_catalogue(): void
    {
        $catalogueNames = collect(OpenTicketFieldCatalogue::guestCombined())
            ->map(static fn ($field): string => $field->name)
            ->all();

        $response = $this->actingAs($this->admin)
            ->get(route('admin.forms.show', 'tickets.open-a-ticket'));

        $response->assertOk()
            ->assertSeeText('Overview')
            ->assertSeeText('Fields')
            ->assertSeeText('Spam protection')
            ->assertSeeText('Privacy')
            ->assertSeeText('Submissions')
            ->assertSeeText('History');

        $fieldsTab = $this->actingAs($this->admin)
            ->get(route('admin.forms.show.tab', ['form' => 'tickets.open-a-ticket', 'tab' => 'fields']));

        $fieldsTab->assertOk();

        foreach ($catalogueNames as $name) {
            $fieldsTab->assertSee('<code>'.$name.'</code>', false);
        }
    }

    public function test_bookings_external_form_shows_overview_only(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', 'core.bookings'))
            ->assertOk()
            ->assertSeeText('Book an appointment')
            ->assertSeeText(__('admin.forms.show.external_only'))
            ->assertDontSee('admin-subnav', false);
    }

    public function test_tab_query_parameter_selects_fields(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', ['form' => 'tickets.open-a-ticket', 'tab' => 'fields']))
            ->assertOk()
            ->assertSee('<code>', false);
    }

    public function test_registration_form_detail_redirects_to_the_list(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', ['form' => 'core.register', 'tab' => 'fields']))
            ->assertRedirect(route('admin.forms.index'));
    }

    public function test_unknown_form_returns_404(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', 'does-not-exist'))
            ->assertNotFound();
    }

    public function test_field_registry_resolves_ticket_open_form(): void
    {
        $fields = app(FormHubDetailsRegistry::class)->fields('tickets.open-a-ticket');

        $this->assertNotEmpty($fields);
        $this->assertSame(
            collect(OpenTicketFieldCatalogue::guestCombined())->pluck('name')->all(),
            collect($fields)->pluck('name')->all(),
        );
    }
}