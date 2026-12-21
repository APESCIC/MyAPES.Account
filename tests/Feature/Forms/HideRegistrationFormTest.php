<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\Forms\FormRegistry;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Registration stays on /register and leaves the Forms hub (#1150).
 */
class HideRegistrationFormTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
    }

    public function test_registration_is_absent_from_the_hub_including_when_filtered(): void
    {
        $this->assertNotNull(app(FormRegistry::class)->find('core.register'));

        $this->actingAs($this->admin)
            ->get(route('admin.forms.index'))
            ->assertOk()
            ->assertDontSeeText('Create a MyAPES account');

        $this->actingAs($this->admin)
            ->get(route('admin.forms.index', ['q' => 'MyAPES account']))
            ->assertOk()
            ->assertDontSeeText('Create a MyAPES account');

        $this->actingAs($this->admin)
            ->get(route('admin.forms.index', ['type' => 'system']))
            ->assertOk()
            ->assertDontSeeText('Create a MyAPES account');

        $this->actingAs($this->admin)
            ->get(route('admin.forms.index', ['module' => 'core']))
            ->assertOk()
            ->assertDontSeeText('Create a MyAPES account')
            ->assertSeeText('Book an appointment');
    }

    public function test_old_registration_detail_url_redirects_to_the_list(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', 'core.register'))
            ->assertRedirect(route('admin.forms.index'));
    }

    public function test_register_page_still_loads_and_can_create_a_public_account(): void
    {
        $this->get(route('public.register'))
            ->assertOk()
            ->assertSeeText('Register');

        $this->post(route('public.register.submit'), [
            'first_name' => 'Alex',
            'last_name' => 'Example',
            'date_of_birth' => '14/03/1990',
            'username' => 'alex.example',
            'email' => 'alex.example@example.test',
            'password' => 'MyAPES-Test-Password-2026!',
            'password_confirmation' => 'MyAPES-Test-Password-2026!',
            'services' => ['apes-cic'],
            'registration_consent' => '1',
        ])->assertRedirect(route('public.register.profile-match'));

        $this->assertDatabaseHas('users', [
            'email' => 'alex.example@example.test',
        ]);
    }
}
