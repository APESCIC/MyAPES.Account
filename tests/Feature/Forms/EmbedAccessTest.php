<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\Role;
use App\Core\Accounts\RoleSource;
use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\AuthorizationRoleMaterializer;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Who can open Embedding: administrator, Manage forms holder, other staff (#1016).
 */
class EmbedAccessTest extends TestCase
{
    use RefreshDatabase;

    private TicketEmbedForm $embed;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->embed = TicketEmbedForm::query()->create([
            'name' => 'Access form',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'embedding_enabled' => true,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://www.apes.org.uk'],
        ]);
    }

    public function test_an_administrator_can_open_embedding_and_rotate_the_key(): void
    {
        $key = $this->key();

        $this->actingAs($this->administrator())
            ->get(route('admin.forms.show', ['form' => $key, 'tab' => 'embedding']))
            ->assertOk()
            ->assertSeeText(__('admin.forms.embedding.make_embeddable'))
            ->assertSeeText(__('admin.forms.embedding.origins'))
            ->assertSeeText(__('admin.forms.embedding.code_heading'))
            ->assertSeeText(__('admin.forms.embedding.preview_heading'))
            ->assertSeeText(__('admin.forms.embedding.rotate'));

        $this->actingAs($this->administrator())
            ->get(route('admin.forms.embed-preview', $key))
            ->assertOk()
            ->assertSeeText(__('admin.forms.embedding.sample_heading'));
    }

    public function test_a_manage_forms_holder_can_open_embedding_but_cannot_rotate_the_key(): void
    {
        $key = $this->key();
        $holder = $this->formsHolder();

        $this->actingAs($holder)
            ->get(route('admin.forms.show', ['form' => $key, 'tab' => 'embedding']))
            ->assertOk()
            ->assertSeeText(__('admin.forms.embedding.make_embeddable'))
            ->assertSeeText(__('admin.forms.embedding.copy_script'))
            ->assertSeeText(__('admin.forms.embedding.preview_heading'))
            ->assertDontSeeText(__('admin.forms.embedding.rotate'));

        $this->actingAs($holder)
            ->get(route('admin.forms.embed-preview', $key))
            ->assertOk();

        $this->actingAs($holder)
            ->post(route('admin.forms.embed-key.rotate', $key))
            ->assertForbidden();
    }

    public function test_staff_without_manage_forms_cannot_open_embedding(): void
    {
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();
        $key = $this->key();

        $this->actingAs($staff)
            ->get(route('admin.forms.show', ['form' => $key, 'tab' => 'embedding']))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('admin.forms.embed-preview', $key))
            ->assertForbidden();

        $this->actingAs($staff)
            ->put(route('admin.forms.embedding.update', $key), [
                'embedding_enabled' => '0',
                'allowed_origins' => "https://www.apes.org.uk\nhttps://example.org",
            ])
            ->assertForbidden();

        $this->actingAs($staff)
            ->post(route('admin.forms.embedding.pause', $key))
            ->assertForbidden();

        $this->embed->refresh();
        $this->assertTrue($this->embed->embeddingIsEnabled());
        $this->assertSame(['https://www.apes.org.uk'], $this->embed->allowed_origins);
        $this->assertSame(TicketEmbedForm::STATUS_LIVE, $this->embed->status);
    }

    private function key(): string
    {
        return 'tickets.embed.'.$this->embed->id;
    }

    private function administrator(): User
    {
        return User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();
    }

    private function formsHolder(): User
    {
        $administrator = $this->administrator();
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();
        $role = Role::query()->create([
            'name' => 'embed-access-'.uniqid(),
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
