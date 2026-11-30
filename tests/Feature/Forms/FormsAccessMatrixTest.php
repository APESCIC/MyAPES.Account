<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\Role;
use App\Core\Accounts\RoleSource;
use App\Core\Accounts\User;
use App\Core\Forms\FormRegistry;
use App\Services\AuthorizationProfile;
use App\Services\AuthorizationRoleMaterializer;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Tickets\Models\TicketEmbedForm;
use Plugins\Tickets\Embed\EmbedToken;
use Tests\TestCase;

/**
 * Forms hub route access matrix (#1001).
 */
class FormsAccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    private TicketEmbedForm $embed;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->embed = TicketEmbedForm::query()->create([
            'name' => 'Matrix copy',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://www.apes.org.uk'],
        ]);
    }

    public function test_admin_can_reach_forms_routes_and_legacy_embed_redirect(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.forms.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.forms.show', 'tickets.open-a-ticket'))
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/tickets/embed-forms')
            ->assertRedirect(route('admin.forms.index'));

        $this->actingAs($admin)
            ->get('/admin/tickets/embed-forms/'.$this->embed->id.'/edit')
            ->assertRedirect(route('admin.forms.show', 'tickets.embed.'.$this->embed->id));

        $this->assertNotNull(app(FormRegistry::class)->find('tickets.embed.'.$this->embed->id));
    }

    public function test_forms_holder_can_reach_forms_routes_but_not_other_admin(): void
    {
        $holder = $this->formsHolder();

        foreach ([
            route('admin.forms.index'),
            route('admin.forms.show', 'tickets.embed.'.$this->embed->id),
            route('admin.forms.show.tab', ['form' => 'tickets.open-a-ticket', 'tab' => 'fields']),
        ] as $url) {
            $this->actingAs($holder)->get($url)->assertOk();
        }

        $this->actingAs($holder)->get(route('admin.modules.index'))->assertForbidden();
        $this->actingAs($holder)->get(route('admin.security.audit-log'))->assertForbidden();
    }

    public function test_staff_without_forms_permission_is_turned_away(): void
    {
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();

        $this->actingAs($staff)->get(route('admin.forms.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.index'))->assertForbidden();
    }

    public function test_public_user_cannot_reach_admin_forms(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.forms.index'))->assertForbidden();
    }

    public function test_embed_public_key_still_loads_for_guests(): void
    {
        $token = EmbedToken::mint($this->embed, 'https://www.apes.org.uk');

        $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->get(route('tickets.embed.show', [
                'publicKey' => $this->embed->public_key,
                'token' => $token,
                'parent_origin' => 'https://www.apes.org.uk',
            ]))
            ->assertOk();
    }

    private function formsHolder(): User
    {
        $administrator = User::factory()
            ->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)
            ->create();
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();
        $role = Role::query()->create([
            'name' => 'matrix-forms',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(AuthorizationProfile::PERMISSION_FORMS_MANAGE);
        app(AuthorizationRoleMaterializer::class)->grant(
            $staff,
            $role->fresh(),
            RoleSource::SOURCE_LOCAL,
            actor: $administrator,
        );
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $staff->fresh();
    }
}