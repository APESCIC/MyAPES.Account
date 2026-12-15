<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormRegistry;
use App\Services\Admin\FormHubListService;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Plugins\Tickets\Embed\EmbedToken;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\Models\TicketEmbedForm;
use Plugins\Tickets\PluginExtensions\TicketsFormsExtension;
use Tests\TestCase;

/**
 * Tickets plugin-scoped forms list (#1103).
 */
class TicketsPluginFormsListTest extends TestCase
{
    use RefreshDatabase;

    private const ORIGIN = 'https://www.apes.org.uk';

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
    }

    public function test_forms_manage_sees_default_and_embed_copy_on_plugin_forms_list(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
        $copy = $this->embedForm('Shelter website');

        $this->actingAs($admin)
            ->get(route('admin.plugins.forms.index', 'tickets'))
            ->assertOk()
            ->assertSeeText('Open a ticket')
            ->assertSeeText('Open a ticket (Shelter website)')
            ->assertSee('href="'.route('admin.forms.show', 'tickets.open-a-ticket').'"', false)
            ->assertSee('href="'.route('admin.forms.show', 'tickets.embed.'.$copy->id).'"', false)
            ->assertSeeText(__('admin.forms.statuses.live'))
            ->assertDontSeeText('Job application');
    }

    public function test_without_forms_manage_returns_forbidden(): void
    {
        $staff = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();

        $this->actingAs($staff)
            ->get(route('admin.plugins.forms.index', 'tickets'))
            ->assertForbidden();
    }

    public function test_plugin_list_keys_match_admin_forms_registry_rows(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
        $copy = $this->embedForm('Clinic website');
        $registry = app(FormRegistry::class);
        $list = app(FormHubListService::class);

        $scoped = $list->filtered($registry, $admin, ownerPlugin: 'tickets')
            ->map(static fn ($form) => $form->key)
            ->sort()
            ->values()
            ->all();

        $fromRegistry = collect($registry->all())
            ->filter(static fn ($form) => ($form->ownerPlugin ?? null) === 'tickets')
            ->map(static fn ($form) => $form->key)
            ->sort()
            ->values()
            ->all();

        $this->assertSame($fromRegistry, $scoped);
        $this->assertContains('tickets.open-a-ticket', $scoped);
        $this->assertContains('tickets.embed.'.$copy->id, $scoped);
        $this->assertNotContains('recruitment.job-application', $scoped);

        $this->actingAs($admin)
            ->get(route('admin.plugins.forms.index', 'tickets'))
            ->assertOk()
            ->assertSee('href="'.route('admin.forms.show', 'tickets.open-a-ticket').'"', false)
            ->assertSee('href="'.route('admin.forms.show', 'tickets.embed.'.$copy->id).'"', false);
    }

    public function test_plugin_detail_shows_manage_forms_when_permitted(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.plugins.show', 'tickets'))
            ->assertOk()
            ->assertSee('data-plugin-manage-forms', false)
            ->assertSee('href="'.route('admin.plugins.forms.index', 'tickets').'"', false)
            ->assertSeeText(__('admin.plugins.manage_forms'))
            ->assertSee('data-extension-manage-forms="'.TicketsFormsExtension::KEY.'"', false)
            ->assertSeeText(__('admin.catalogue.extension_shipped'));
    }

    public function test_pausing_one_embed_copy_stops_only_that_embed(): void
    {
        config(['myapes.bot_protection.enabled' => false]);
        Notification::fake();
        RateLimiter::clear('guest-open-ticket:ip:127.0.0.1');

        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
        $paused = $this->embedForm('Shelter website');
        $stillLive = $this->embedForm('Clinic website');

        $this->actingAs($admin)
            ->post(route('admin.forms.ticket-copy.pause', 'tickets.embed.'.$paused->id))
            ->assertRedirect();

        $paused->refresh();
        $stillLive->refresh();
        $this->assertSame(TicketEmbedForm::STATUS_PAUSED, $paused->status);
        $this->assertFalse($paused->is_active);
        $this->assertSame(TicketEmbedForm::STATUS_LIVE, $stillLive->status);
        $this->assertTrue($stillLive->is_active);
        $this->assertFalse($paused->acceptsSubmissions());
        $this->assertTrue($stillLive->acceptsSubmissions());

        $registry = app(FormRegistry::class);
        $this->assertSame(FormDefinition::STATUS_PAUSED, $registry->find('tickets.embed.'.$paused->id)?->status);
        $this->assertSame(FormDefinition::STATUS_LIVE, $registry->find('tickets.embed.'.$stillLive->id)?->status);
        $this->assertSame(FormDefinition::STATUS_LIVE, $registry->find('tickets.open-a-ticket')?->status);

        $this->actingAs($admin)
            ->get(route('admin.plugins.forms.index', 'tickets'))
            ->assertOk()
            ->assertSeeText('Open a ticket (Shelter website)')
            ->assertSeeText('Open a ticket (Clinic website)')
            ->assertSee('href="'.route('admin.forms.show', 'tickets.open-a-ticket').'"', false)
            ->assertSeeText(__('admin.forms.statuses.paused'))
            ->assertSeeText(__('admin.forms.statuses.live'));

        $this->app['auth']->logout();

        $this->withHeader('Origin', self::ORIGIN)
            ->post(route('tickets.embed.store', $paused->public_key), [])
            ->assertForbidden()
            ->assertSeeText(__('tickets::embed.inactive'));

        $this->withHeader('Origin', self::ORIGIN)
            ->get(route('tickets.embed.show', [
                'publicKey' => $paused->public_key,
                'token' => EmbedToken::mint($paused, self::ORIGIN),
                'parent_origin' => self::ORIGIN,
            ]))
            ->assertForbidden()
            ->assertSeeText(__('tickets::embed.inactive'));

        $this->withHeader('Origin', self::ORIGIN)
            ->get(route('tickets.embed.show', [
                'publicKey' => $stillLive->public_key,
                'token' => EmbedToken::mint($stillLive, self::ORIGIN),
                'parent_origin' => self::ORIGIN,
            ]))
            ->assertOk()
            ->assertSee('data-myapes-embed-form', false);

        $this->get(route('tickets.public.index'))
            ->assertOk()
            ->assertSee('data-public-open-ticket-mode="form"', false)
            ->assertSee('data-public-open-ticket-form', false);

        $this->post(route('tickets.public.store'), [
            'service' => 'shelter-rescue',
            'service_area' => 'adoption',
            'subject' => 'Guest needs help',
            'priority' => 'medium',
            'description' => '<p>Please help with adoption.</p>',
            'first_name' => 'Jamie',
            'last_name' => 'Taylor',
            'date_of_birth' => '14/03/1990',
            'address_line_1' => '10 High Street',
            'town_city' => 'Leeds',
            'postcode' => 'LS1 1AA',
            'mobile_number' => '+447700900123',
            'email' => 'jamie.taylor@example.com',
            'registration_consent' => '1',
            '_form_started' => now()->subSeconds(5)->getTimestampMs(),
        ])->assertRedirect(route('tickets.public.check-email'));

        $ticket = SupportTicket::query()->where('subject', 'Guest needs help')->first();
        $this->assertNotNull($ticket);
        $this->assertNull($ticket->embed_form_id);
        $this->assertSame('open', $ticket->status);
    }

    private function embedForm(string $name): TicketEmbedForm
    {
        return TicketEmbedForm::query()->create([
            'name' => $name,
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'enabled_services' => ['apes-cic', 'shelter-rescue'],
            'allowed_origins' => [self::ORIGIN],
        ]);
    }
}
