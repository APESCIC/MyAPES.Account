<?php

namespace Tests\Feature\Forms;

use App\Core\Embed\EmbedSessionToken;
use App\Core\Embed\EmbedSubmitToken;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\Feature\Forms\Concerns\InteractsWithEmbedForms;
use Tests\TestCase;

/**
 * Per-form frame-ancestors, token CORS and form-bound tokens (#1009).
 */
class EmbedSecurityHeadersTest extends TestCase
{
    use InteractsWithEmbedForms;
    use RefreshDatabase;

    private TicketEmbedForm $form;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        config(['myapes.bot_protection.enabled' => false]);
        $this->form = $this->makeLiveEmbed();
    }

    public function test_frame_ancestors_lists_only_the_forms_allowed_websites(): void
    {
        $token = EmbedSessionToken::mint($this->form, $this->embedOrigin());

        $policy = $this->withHeader('Origin', $this->embedOrigin())
            ->get(route('embed.forms.show', [
                'publicKey' => $this->form->public_key,
                'token' => $token,
                'parent_origin' => $this->embedOrigin(),
            ]))
            ->assertOk()
            ->headers
            ->get('Content-Security-Policy');

        $this->assertNotNull($policy);
        $this->assertStringContainsString('frame-ancestors https://www.apes.org.uk https://www.example.org', $policy);
        $this->assertStringNotContainsString('https://evil.example', $policy);
        $this->assertStringNotContainsString("frame-ancestors 'self'", $policy);
        $this->assertStringContainsString('script-src', $policy);
    }

    public function test_non_embed_pages_keep_their_headers_and_have_no_embed_cors(): void
    {
        $response = $this->get(route('public.login'))->assertOk();
        $policy = $response->headers->get('Content-Security-Policy')
            ?? $response->headers->get('Content-Security-Policy-Report-Only');

        $this->assertNotNull($policy);
        $this->assertStringContainsString("frame-ancestors 'self'", $policy);
        $response->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_token_endpoint_reflects_an_allowlisted_origin_only(): void
    {
        $allowed = $this->withHeader('Origin', $this->embedOrigin())
            ->getJson(route('embed.forms.token', $this->form->public_key))
            ->assertOk();

        $allowed->assertHeader('Access-Control-Allow-Origin', $this->embedOrigin());
        $this->assertStringContainsString('Origin', (string) $allowed->headers->get('Vary'));
        $allowed->assertHeaderMissing('Access-Control-Allow-Credentials');

        $this->call('OPTIONS', route('embed.forms.token', $this->form->public_key), [], [], [], [
            'HTTP_ORIGIN' => $this->embedOrigin(),
        ])->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', $this->embedOrigin());

        $denied = $this->withHeader('Origin', 'https://evil.example')
            ->getJson(route('embed.forms.token', $this->form->public_key))
            ->assertForbidden();
        $denied->assertHeaderMissing('Access-Control-Allow-Origin');

        $show = $this->withHeader('Origin', $this->embedOrigin())
            ->get(route('embed.forms.show', [
                'publicKey' => $this->form->public_key,
                'token' => $allowed->json('token'),
                'parent_origin' => $this->embedOrigin(),
            ]))
            ->assertOk();
        $show->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_a_token_minted_for_one_form_is_refused_on_another(): void
    {
        $other = $this->makeLiveEmbed(['name' => 'Other form']);
        $payload = $this->embedPayload($other, $this->embedOrigin(), [
            'embed_token' => EmbedSessionToken::mint($this->form, $this->embedOrigin()),
            'embed_submit_token' => EmbedSubmitToken::mint($other, $this->embedOrigin()),
            'email' => 'other@example.com',
        ]);

        $this->postEmbed($other, $payload)
            ->assertStatus(422)
            ->assertSee(__('tickets::embed.validation.token'), false);

        $this->assertSame(0, SupportTicket::query()->count());
    }
}
