<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\BotProtection\BotProtection;
use App\Services\AdminSearchCatalogue;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Plugins\Tickets\Embed\EmbedToken;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Legacy Admin embed-forms URLs redirect into the Forms hub (#992).
 */
class EmbedFormsRedirectTest extends TestCase
{
    use RefreshDatabase;

    private TicketEmbedForm $embedForm;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        config(['myapes.bot_protection.enabled' => false]);

        $this->embedForm = TicketEmbedForm::query()->create([
            'name' => 'Fixture site',
            'public_key' => 'tef_fixtureredirecttest0000000000000001',
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'enabled_services' => ['apes-cic'],
            'allowed_origins' => ['https://www.apes.org.uk', 'https://myapes-account.test'],
        ]);
    }

    public function test_legacy_list_and_edit_urls_redirect_to_forms_hub(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.tickets.embed-forms.index'))
            ->assertRedirect(route('admin.forms.index'))
            ->assertStatus(301);

        $this->actingAs($admin)
            ->get(route('admin.tickets.embed-forms.create'))
            ->assertRedirect(route('admin.forms.index'))
            ->assertStatus(301);

        $this->actingAs($admin)
            ->get(route('admin.tickets.embed-forms.edit', $this->embedForm))
            ->assertRedirect(route('admin.forms.show', 'tickets.embed.'.$this->embedForm->id))
            ->assertStatus(301);
    }

    public function test_ctrl_k_embed_keywords_point_at_forms(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
        $this->actingAs($admin);

        $entries = collect(app(AdminSearchCatalogue::class)->entriesFor($admin));
        $this->assertNull($entries->firstWhere('id', 'admin.tickets.embed-forms'));

        $forms = $entries->firstWhere('id', 'admin.forms');
        $this->assertNotNull($forms);
        $joined = implode(' ', $forms['keywords']);
        $this->assertStringContainsStringIgnoringCase('embed', $joined);
    }

    public function test_fixture_public_key_still_loads_embed_form(): void
    {
        $token = EmbedToken::mint($this->embedForm, 'https://www.apes.org.uk');

        $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->get(route('tickets.embed.show', [
                'publicKey' => $this->embedForm->public_key,
                'token' => $token,
                'parent_origin' => 'https://www.apes.org.uk',
            ]))
            ->assertOk()
            ->assertSee('data-myapes-embed-form', false);
    }

    public function test_loader_url_is_unchanged(): void
    {
        $this->get(route('tickets.embed.loader'))
            ->assertOk();
    }
}