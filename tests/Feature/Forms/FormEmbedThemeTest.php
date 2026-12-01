<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use App\Support\Theme\EmbedTheme;
use App\Support\Theme\ThemeRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Tickets\Embed\EmbedToken;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Theme inside the embed (#1007).
 */
class FormEmbedThemeTest extends TestCase
{
    use RefreshDatabase;

    private TicketEmbedForm $embed;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->embed = TicketEmbedForm::query()->create([
            'name' => 'Theme form',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'embedding_enabled' => true,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://www.apes.org.uk'],
        ]);
        $this->embed->refresh();
    }

    public function test_defaults_are_glassy_and_match_device(): void
    {
        $this->assertSame(EmbedTheme::DEFAULT_SKIN, $this->embed->theme_skin);
        $this->assertSame(EmbedTheme::DEFAULT_MODE, $this->embed->theme_mode);
        $this->assertTrue(ThemeRegistry::hasSkin('glassy'));
        $this->assertArrayHasKey('glassy', EmbedTheme::skins());
        $this->assertArrayNotHasKey('jungle', EmbedTheme::skins());

        $html = $this->actingAs($this->administrator())
            ->get(route('admin.forms.show', ['form' => $this->key(), 'tab' => 'embedding']))
            ->assertOk()
            ->assertSee('value="glassy"', false)
            ->assertSee('value="match"', false)
            ->assertSee(__('admin.forms.embedding.theme_match'), false)
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<select id="theme-skin"[^>]*>\s*<option value="glassy"/',
            $html,
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<select id="theme-skin"[^>]*>.*?value="jungle"/s',
            $html,
        );
    }

    public function test_saved_theme_renders_and_snippet_can_override_it(): void
    {
        $this->actingAs($this->administrator())
            ->put(route('admin.forms.embedding.theme', $this->key()), [
                'theme_skin' => 'glassy',
                'theme_mode' => 'dark',
            ])
            ->assertRedirect();

        $this->embed->refresh();
        $this->assertSame('glassy', $this->embed->theme_skin);
        $this->assertSame('dark', $this->embed->theme_mode);

        auth()->logout();

        $token = EmbedToken::mint($this->embed, 'https://www.apes.org.uk');

        $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->get(route('embed.forms.show', [
                'publicKey' => $this->embed->public_key,
                'token' => $token,
                'parent_origin' => 'https://www.apes.org.uk',
            ]))
            ->assertOk()
            ->assertSee('data-skin="glassy"', false)
            ->assertSee('data-theme="dark"', false)
            ->assertDontSee('data-theme-mode="match"', false);

        $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->get(route('embed.forms.show', [
                'publicKey' => $this->embed->public_key,
                'token' => $token,
                'parent_origin' => 'https://www.apes.org.uk',
                'theme' => 'light',
            ]))
            ->assertOk()
            ->assertSee('data-skin="glassy"', false)
            ->assertSee('data-theme="light"', false);

        $this->embed->refresh();
        $this->assertSame('dark', $this->embed->theme_mode);

        $this->get(route('embed.forms.loader'))
            ->assertOk()
            ->assertSee("el.getAttribute('data-theme')", false);
    }

    public function test_changing_theme_is_wired_into_the_preview_before_save(): void
    {
        $html = $this->actingAs($this->administrator())
            ->get(route('admin.forms.show', ['form' => $this->key(), 'tab' => 'embedding']))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-preview-live', $html);
        $this->assertStringContainsString('name="theme_mode"', $html);
        $this->assertStringContainsString("field.addEventListener('change', refresh)", $html);
        $this->assertStringContainsString("params.set('theme_mode', mode.value)", $html);

        $this->embed->refresh();
        $this->assertSame(EmbedTheme::MODE_MATCH, $this->embed->theme_mode);
    }

    private function key(): string
    {
        return 'tickets.embed.'.$this->embed->id;
    }

    private function administrator(): User
    {
        return User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();
    }
}
