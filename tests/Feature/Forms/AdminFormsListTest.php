<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Services\AdminSearchCatalogue;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Admin → Forms list page (#990).
 */
class AdminFormsListTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
    }

    public function test_admin_sees_registered_forms_with_columns_and_filters_persist(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.forms.index', [
                'type' => 'ticket',
                'status' => 'live',
                'q' => 'Open',
            ]));

        $response->assertOk()
            ->assertSeeText('Forms')
            ->assertSeeText('Open a ticket')
            ->assertSee('name="type"', false)
            ->assertSee('value="ticket"', false)
            ->assertSee('value="live"', false)
            ->assertSee('value="Open"', false)
            ->assertSeeText('Submissions (30 days)');

        $this->actingAs($this->admin)
            ->get(route('admin.forms.index', ['type' => 'external']))
            ->assertOk()
            ->assertSeeText('Book an appointment')
            ->assertDontSeeText('Create a MyAPES account');
    }

    public function test_ctrl_k_catalogue_includes_forms_and_embed_keywords(): void
    {
        $this->actingAs($this->admin);
        $catalogue = app(AdminSearchCatalogue::class)->entriesFor($this->admin);
        $forms = collect($catalogue)->firstWhere('id', 'admin.forms');

        $this->assertNotNull($forms);
        $this->assertSame(route('admin.forms.index'), $forms['url']);
        $joined = implode(' ', $forms['keywords']);
        $this->assertTrue(
            str_contains(mb_strtolower($joined), 'forms')
            || str_contains(mb_strtolower($joined), 'embed')
            || str_contains(mb_strtolower($joined), 'iframe'),
            'Keywords: '.$joined,
        );
    }

    public function test_submissions_link_points_at_filtered_list(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.forms.index'))
            ->assertOk()
            ->assertSee('href="'.route('apes-cic.tickets.index').'"', false)
            ->assertSee('href="'.route('admin.public-accounts.index').'"', false)
            ->assertSee('href="'.route('apes-cic.recruitment.applications.index').'"', false);
    }
}
