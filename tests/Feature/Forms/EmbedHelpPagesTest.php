<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\Role;
use App\Core\Accounts\RoleSource;
use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\AuthorizationRoleMaterializer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Help and guides describe embedding in the words on the live screens (#1017).
 */
class EmbedHelpPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_public_help_page_tells_website_editors_what_to_do(): void
    {
        $html = $this->get(route('help'))->assertOk()->getContent();

        $this->assertStringContainsString(__('public.legal.help.blade.embed_ticket'), $html);
        $this->assertStringContainsString(__('public.legal.help.blade.embed_ticket_paste'), $html);
        $this->assertStringContainsString(__('public.legal.help.blade.embed_ticket_preview'), $html);
        $this->assertStringContainsString(__('public.legal.help.blade.embed_ticket_website'), $html);
        $this->assertDoesNotMatchRegularExpression('/cloudron/i', $html);
        $this->assertStringNotContainsString('tef_', $html);
        $this->assertStringNotContainsString('ref_', $html);
        $this->assertStringNotContainsString('signing_secret', $html);
        $this->assertStringNotContainsString('Admin → Embed forms', $html);
    }

    public function test_the_staff_guide_explains_embedding_for_manage_forms_holders(): void
    {
        $holder = $this->formsHolder();

        $this->actingAs($holder)
            ->get(route('help.staff'))
            ->assertOk()
            ->assertSeeText(__('help.staff.forms.heading'))
            ->assertSeeText(__('help.staff.forms.extensions'))
            ->assertSeeText(__('help.staff.forms.host'))
            ->assertSeeText(__('help.staff.forms.embed'))
            ->assertSeeText(__('help.staff.forms.steps'))
            ->assertSee('id="forms"', false);

        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();

        $this->actingAs($staff)
            ->get(route('help.staff'))
            ->assertOk()
            ->assertDontSeeText(__('help.staff.forms.heading'));
    }

    public function test_the_admin_guide_describes_the_embedding_tab(): void
    {
        $admin = User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();

        $this->actingAs($admin)
            ->get(route('help.admin'))
            ->assertOk()
            ->assertSeeText(__('help.admin.forms.hub'))
            ->assertSeeText(__('help.admin.forms.extensions'))
            ->assertSeeText(__('help.admin.forms.host'))
            ->assertSeeText(__('help.admin.forms.embedding_heading'))
            ->assertSeeText(__('help.admin.forms.embedding'))
            ->assertSee('id="embedding"', false);
    }

    private function formsHolder(): User
    {
        $administrator = User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();
        $role = Role::query()->create([
            'name' => 'embed-help-'.uniqid(),
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo(AuthorizationProfile::PERMISSION_FORMS_MANAGE);
        app(AuthorizationRoleMaterializer::class)->grant(
            $staff,
            $role->fresh(),
            RoleSource::SOURCE_LOCAL,
            actor: $administrator,
        );

        return $staff->fresh();
    }
}
