<?php

namespace Tests\Feature\Forms;

use App\Core\Embed\EmbedSessionToken;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Plugins\Tickets\Embed\EmbedToken;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\Feature\Forms\Concerns\InteractsWithEmbedForms;
use Tests\TestCase;

/**
 * The embed engine still accepts v0.69.0 keys and session tokens (#1016).
 */
class EmbedLegacyEngineTest extends TestCase
{
    use InteractsWithEmbedForms;
    use RefreshDatabase;

    private TicketEmbedForm $form;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        config(['myapes.bot_protection.enabled' => false]);
        $this->form = $this->makeLiveEmbed([
            'name' => 'v0.69.0 site',
            'public_key' => 'tef_v0690legacykey00000000000000000001',
        ]);
    }

    public function test_a_v0690_token_still_opens_the_form_on_both_paths(): void
    {
        $origin = $this->embedOrigin();
        $token = $this->legacyToken($this->form, $origin);

        $this->assertTrue(EmbedSessionToken::validFor($this->form, $token, $origin));
        $this->assertTrue(EmbedToken::validFor($this->form, $token, $origin));
        $this->assertSame($this->form->id, EmbedToken::parse($token)['form_id']);
        $this->assertSame($this->form->public_key, EmbedSessionToken::parse($token)['public_key']);

        foreach (['tickets.embed.show', 'embed.forms.show'] as $route) {
            $this->withHeader('Origin', $origin)
                ->get(route($route, [
                    'publicKey' => $this->form->public_key,
                    'token' => $token,
                    'parent_origin' => $origin,
                ]))
                ->assertOk()
                ->assertSee('data-myapes-embed-form', false);
        }
    }

    public function test_tokens_that_are_not_v1_or_that_use_a_replaced_key_are_refused(): void
    {
        $origin = $this->embedOrigin();
        $current = $this->legacyToken($this->form, $origin);

        $this->assertFalse(EmbedSessionToken::validFor(
            $this->form,
            $this->legacyToken($this->form, $origin, version: 0),
            $origin,
        ));
        $this->assertNull(EmbedSessionToken::parse($this->legacyToken($this->form, $origin, includeVersion: false)));
        $this->assertFalse(EmbedSessionToken::validFor(
            $this->form,
            $this->legacyToken($this->form, $origin, exp: now()->getTimestamp() - 60),
            $origin,
        ));

        $oldKey = $this->form->public_key;
        $this->form->forceFill([
            'public_key' => TicketEmbedForm::newPublicKey(),
        ])->save();
        $this->form->refresh();

        $this->assertFalse(EmbedSessionToken::validFor($this->form, $current, $origin));
        $this->get(route('embed.forms.show', $oldKey))->assertNotFound();
        $this->get(route('tickets.embed.show', $oldKey))->assertNotFound();
        $this->withHeader('Origin', $origin)
            ->get(route('embed.forms.show', [
                'publicKey' => $this->form->public_key,
                'token' => $current,
                'parent_origin' => $origin,
            ]))
            ->assertForbidden();
    }

    private function legacyToken(
        TicketEmbedForm $form,
        string $origin,
        int $version = 1,
        bool $includeVersion = true,
        ?int $exp = null,
    ): string {
        $payload = [
            'form_id' => $form->id,
            'public_key' => $form->public_key,
            'origin' => TicketEmbedForm::normaliseOrigin($origin),
            'exp' => $exp ?? now()->getTimestamp() + EmbedSessionToken::TTL_SECONDS,
        ];

        if ($includeVersion) {
            $payload['v'] = $version;
        }

        return Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR));
    }
}
