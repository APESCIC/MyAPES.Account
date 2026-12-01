<?php

namespace Tests\Feature\Forms;

use App\Core\Embed\EmbedSubmitToken;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\Models\TicketEmbedForm;
use ReflectionMethod;
use Tests\Feature\Forms\Concerns\InteractsWithEmbedForms;
use Tests\TestCase;

/**
 * One-time submit token instead of a third-party session cookie (#1010).
 */
class EmbedSubmitTokenTest extends TestCase
{
    use InteractsWithEmbedForms;
    use RefreshDatabase;

    private TicketEmbedForm $form;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        config(['myapes.bot_protection.enabled' => false]);
        Notification::fake();
        $this->form = $this->makeLiveEmbed();
    }

    public function test_a_missing_submit_token_is_refused(): void
    {
        $payload = $this->embedPayload($this->form, $this->embedOrigin(), [
            'embed_submit_token' => '',
        ]);

        $this->postEmbed($this->form, $payload)
            ->assertStatus(422)
            ->assertSee(__('tickets::embed.validation.submit_token'), false);

        $this->assertSame(0, SupportTicket::query()->count());
    }

    public function test_an_expired_submit_token_is_refused(): void
    {
        $payload = $this->embedPayload($this->form, $this->embedOrigin());
        $this->travel(EmbedSubmitToken::ttl() + 30)->seconds();

        $this->postEmbed($this->form, $payload)
            ->assertStatus(422)
            ->assertSee(__('tickets::embed.validation.submit_token'), false);

        $this->travelBack();
        $this->assertSame(0, SupportTicket::query()->count());
    }

    public function test_a_replayed_submit_token_is_refused(): void
    {
        $payload = $this->embedPayload($this->form, $this->embedOrigin());

        $this->postEmbed($this->form, $payload)->assertOk();
        $this->postEmbed($this->form, $payload)
            ->assertStatus(422)
            ->assertSee(__('tickets::embed.validation.submit_token'), false);

        $this->assertSame(1, SupportTicket::query()->count());
    }

    public function test_submit_works_from_the_iframe_without_a_cross_site_session_cookie(): void
    {
        config(['app.url' => 'https://myapes-account.test']);
        $payload = $this->embedPayload($this->form, $this->embedOrigin());

        $response = $this->postEmbed($this->form, $payload, 'https://myapes-account.test')
            ->assertOk()
            ->assertSeeText('Check your email');

        foreach ($response->headers->getCookies() as $cookie) {
            $this->assertNotSame('none', strtolower((string) $cookie->getSameSite()));
        }

        $this->assertNotSame('none', strtolower((string) config('session.same_site')));
        $this->assertSame(1, SupportTicket::query()->count());

        $form = $this->withHeader('Origin', 'https://myapes-account.test')
            ->get(route('embed.forms.show', [
                'publicKey' => $this->form->public_key,
                'token' => $payload['embed_token'],
                'parent_origin' => $this->embedOrigin(),
            ]))
            ->assertOk();
        $form->assertDontSee('name="_token"', false);
        $form->assertSee('name="embed_submit_token"', false);
        $form->assertSee('data-embed-credentials="omit"', false);

        $this->get(route('embed.forms.loader'))
            ->assertOk()
            ->assertSee("credentials: 'omit'", false);
    }

    public function test_embed_posts_are_outside_session_csrf(): void
    {
        $middleware = app(ValidateCsrfToken::class);
        $method = new ReflectionMethod($middleware, 'inExceptArray');

        $embed = Request::create('/embed/forms/'.$this->form->public_key, 'POST');
        $login = Request::create('/login', 'POST');

        $this->assertTrue($method->invoke($middleware, $embed));
        $this->assertFalse($method->invoke($middleware, $login));
    }
}
