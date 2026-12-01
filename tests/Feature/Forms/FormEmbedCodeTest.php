<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\Role;
use App\Core\Accounts\RoleSource;
use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\AuthorizationRoleMaterializer;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Tickets\Embed\EmbedSnippets;
use Plugins\Tickets\Embed\EmbedToken;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Embed code, copy control and key rotation (#1006).
 */
class FormEmbedCodeTest extends TestCase
{
    use RefreshDatabase;

    private TicketEmbedForm $embed;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->embed = TicketEmbedForm::query()->create([
            'name' => 'Code form',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'embedding_enabled' => true,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://www.apes.org.uk'],
        ]);
    }

    public function test_embedding_tab_shows_script_and_iframe_snippets(): void
    {
        $script = EmbedSnippets::script($this->embed);
        $iframe = EmbedSnippets::iframe($this->embed);

        $this->assertStringContainsString('data-myapes-form-embed', $script);
        $this->assertStringContainsString('data-public-key="'.$this->embed->public_key.'"', $script);
        $this->assertStringContainsString('/embed/forms/loader.js', $script);
        $this->assertStringContainsString('title="'.__('tickets::embed.title').'"', $iframe);
        $this->assertStringContainsString('loading="lazy"', $iframe);

        $this->actingAs($this->formsHolder())
            ->get(route('admin.forms.show', ['form' => $this->key(), 'tab' => 'embedding']))
            ->assertOk()
            ->assertSee('data-myapes-form-embed', false)
            ->assertSee($this->embed->public_key, false)
            ->assertSee('/embed/forms/loader.js', false)
            ->assertSee('loading=&quot;lazy&quot;', false)
            ->assertSee('id="embed-script-snippet"', false)
            ->assertSee('id="embed-iframe-snippet"', false);
    }

    public function test_copy_control_is_a_button_and_announces_copied(): void
    {
        $html = $this->actingAs($this->formsHolder())
            ->get(route('admin.forms.show', ['form' => $this->key(), 'tab' => 'embedding']))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('<button type="button" data-copy-snippet="embed-script-snippet">', $html);
        $this->assertStringContainsString('<button type="button" data-copy-snippet="embed-iframe-snippet">', $html);
        $this->assertStringContainsString('id="embed-copy-live"', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
        $this->assertStringContainsString('data-copied="'.e(__('admin.forms.embedding.copied')).'"', $html);
        $this->assertStringNotContainsString('navigator.clipboard', $html);
    }

    public function test_only_admins_can_rotate_and_the_old_key_is_refused(): void
    {
        $key = $this->key();
        $oldKey = $this->embed->public_key;
        $oldToken = EmbedToken::mint($this->embed, 'https://www.apes.org.uk');

        $this->actingAs($this->formsHolder())
            ->get(route('admin.forms.show', ['form' => $key, 'tab' => 'embedding']))
            ->assertOk()
            ->assertDontSee(__('admin.forms.embedding.rotate_warning'), false);

        $this->actingAs($this->formsHolder())
            ->post(route('admin.forms.embed-key.rotate', $key))
            ->assertForbidden();

        $this->embed->refresh();
        $this->assertSame($oldKey, $this->embed->public_key);

        $this->actingAs($this->administrator())
            ->get(route('admin.forms.show', ['form' => $key, 'tab' => 'embedding']))
            ->assertOk()
            ->assertSee(__('admin.forms.embedding.rotate_warning'), false);

        $this->actingAs($this->administrator())
            ->post(route('admin.forms.embed-key.rotate', $key))
            ->assertRedirect(route('admin.forms.show', ['form' => $key, 'tab' => 'embedding']));

        $this->embed->refresh();
        $this->assertNotSame($oldKey, $this->embed->public_key);

        $this->get(route('embed.forms.show', $oldKey))->assertNotFound();
        $this->get(route('embed.forms.token', $oldKey))->assertNotFound();

        $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->get(route('embed.forms.show', [
                'publicKey' => $this->embed->public_key,
                'token' => $oldToken,
                'parent_origin' => 'https://www.apes.org.uk',
            ]))
            ->assertForbidden();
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
            'name' => 'forms-code-'.uniqid(),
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
