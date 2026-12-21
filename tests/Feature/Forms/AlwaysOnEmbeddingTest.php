<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\Embed\EmbedSessionToken;
use App\Core\Forms\CustomForm;
use App\Core\Forms\CustomFormSubmission;
use App\Core\Forms\FormRegistry;
use App\Services\Forms\DefaultFormInstaller;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Always-on embedding (#1154).
 */
class AlwaysOnEmbeddingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        app(DefaultFormInstaller::class)->install();
        $this->admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
    }

    public function test_embedding_tab_has_no_make_embeddable_switch(): void
    {
        $html = $this->actingAs($this->admin)
            ->get(route('admin.forms.show', ['form' => 'tickets.open-a-ticket', 'tab' => 'embedding']))
            ->assertOk()
            ->assertSee('data-myapes-form-embed', false)
            ->assertSee('/embed/forms/loader.js', false)
            ->getContent();

        $this->assertStringNotContainsString('name="embedding_enabled"', $html);
        $this->assertStringNotContainsString('Make embeddable', $html);
    }

    public function test_open_a_ticket_and_contact_us_can_save_allowed_websites(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.forms.embedding.update', 'tickets.open-a-ticket'), [
                'allowed_origins' => 'https://www.apes.org.uk',
            ])
            ->assertRedirect(route('admin.forms.show', ['form' => 'tickets.open-a-ticket', 'tab' => 'embedding']));

        $this->assertSame(
            ['https://www.apes.org.uk'],
            TicketEmbedForm::openTicketEmbed()?->allowed_origins,
        );

        $this->actingAs($this->admin)
            ->put(route('admin.forms.embedding.update', 'custom.contact-us'), [
                'allowed_origins' => 'https://www.apes.org.uk',
            ])
            ->assertRedirect();

        $this->assertSame(
            ['https://www.apes.org.uk'],
            CustomForm::query()->where('is_default', true)->value('allowed_origins'),
        );
    }

    public function test_open_a_ticket_has_its_own_embed_code_and_is_not_listed_twice(): void
    {
        $embed = TicketEmbedForm::openTicketEmbed();
        $this->assertNotNull($embed);
        $this->assertTrue(app(FormRegistry::class)->find('tickets.open-a-ticket')?->embeddable);

        $keys = collect(app(FormRegistry::class)->all())->pluck('key');
        $this->assertFalse($keys->contains('tickets.embed.'.$embed->id));

        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', ['form' => 'tickets.open-a-ticket', 'tab' => 'embedding']))
            ->assertOk()
            ->assertSee($embed->public_key, false)
            ->assertSee('id="embed-iframe-snippet"', false);
    }

    public function test_a_new_custom_form_shows_embed_code_straight_away(): void
    {
        $form = CustomForm::query()->create([
            'name' => 'Clinic enquiry draft',
            'form_type' => CustomForm::TYPE_CUSTOM,
            'status' => CustomForm::STATUS_DRAFT,
            'is_default' => false,
            'public_key' => CustomForm::newPublicKey(),
            'allowed_origins' => [],
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', ['form' => 'custom.form.'.$form->id, 'tab' => 'embedding']))
            ->assertOk()
            ->assertSee($form->public_key, false)
            ->assertSee('data-myapes-form-embed', false)
            ->assertDontSee('name="embedding_enabled"', false);
    }

    public function test_an_embedded_custom_form_loads_only_on_an_allowed_website(): void
    {
        $form = $this->liveContact();
        $form->forceFill(['allowed_origins' => ['https://www.apes.org.uk']])->save();

        $this->withHeader('Origin', 'https://evil.example')
            ->getJson(route('embed.forms.token', $form->public_key))
            ->assertForbidden();

        $minted = $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->getJson(route('embed.forms.token', $form->public_key))
            ->assertOk();

        $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->get(route('embed.forms.show', [
                'publicKey' => $form->public_key,
                'token' => $minted->json('token'),
                'parent_origin' => 'https://www.apes.org.uk',
            ]))
            ->assertOk()
            ->assertSeeText('Contact us');
    }

    public function test_pause_hides_the_embedded_form_and_keeps_its_websites(): void
    {
        $embed = TicketEmbedForm::query()->create([
            'name' => 'Website form',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'embedding_enabled' => false,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://www.apes.org.uk'],
        ]);
        $key = 'tickets.embed.'.$embed->id;

        $this->assertTrue($embed->fresh()->acceptsSubmissions());

        $this->actingAs($this->admin)
            ->post(route('admin.forms.embedding.pause', $key))
            ->assertRedirect();

        $embed->refresh();
        $this->assertSame(TicketEmbedForm::STATUS_PAUSED, $embed->status);
        $this->assertSame(['https://www.apes.org.uk'], $embed->allowed_origins);
        $this->assertFalse($embed->acceptsSubmissions());

        $this->app['auth']->logout();
        $this->get(route('embed.forms.show', $embed->public_key))
            ->assertForbidden()
            ->assertSeeText(__('tickets::embed.inactive'));
    }

    public function test_system_and_booking_forms_show_no_embed_code(): void
    {
        $this->assertFalse(app(FormRegistry::class)->find('core.register')?->embeddable);
        $this->assertFalse(app(FormRegistry::class)->find('core.bookings')?->embeddable);

        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', 'core.register'))
            ->assertRedirect(route('admin.forms.index'));

        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', 'core.bookings'))
            ->assertOk()
            ->assertDontSee('data-myapes-form-embed', false);
    }

    public function test_an_existing_ticket_embed_key_still_opens(): void
    {
        $embed = TicketEmbedForm::query()->create([
            'name' => 'Existing snippet',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'embedding_enabled' => false,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://www.apes.org.uk'],
        ]);
        $token = EmbedSessionToken::mint($embed, 'https://www.apes.org.uk');

        $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->get(route('embed.forms.show', [
                'publicKey' => $embed->public_key,
                'token' => $token,
                'parent_origin' => 'https://www.apes.org.uk',
            ]))
            ->assertOk()
            ->assertSee('name="first_name"', false);
    }

    public function test_a_live_custom_embed_accepts_a_submission(): void
    {
        $form = $this->liveContact();
        $form->forceFill(['allowed_origins' => ['https://www.apes.org.uk']])->save();
        $token = EmbedSessionToken::mint($form, 'https://www.apes.org.uk');
        $show = $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->get(route('embed.forms.show', [
                'publicKey' => $form->public_key,
                'token' => $token,
                'parent_origin' => 'https://www.apes.org.uk',
            ]))
            ->assertOk();

        preg_match('/name="embed_submit_token" value="([^"]+)"/', $show->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);

        $this->post(route('embed.forms.store', $form->public_key), [
            'embed_token' => $token,
            'embed_submit_token' => html_entity_decode($matches[1]),
            'parent_origin' => 'https://www.apes.org.uk',
            'your_name' => 'Sam Taylor',
            'email' => 'sam@example.test',
            'message' => 'Hello from the website.',
        ])->assertOk()->assertSeeText('Thank you');

        $this->assertSame(1, CustomFormSubmission::query()->where('custom_form_id', $form->id)->count());
    }

    private function liveContact(): CustomForm
    {
        $form = CustomForm::query()->where('is_default', true)->firstOrFail();
        $form->load('fields');

        return $form;
    }
}
