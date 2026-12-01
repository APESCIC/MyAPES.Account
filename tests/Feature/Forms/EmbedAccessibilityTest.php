<?php

namespace Tests\Feature\Forms;

use App\Core\Embed\EmbedSessionToken;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Forms\Concerns\InteractsWithEmbedForms;
use Tests\TestCase;

/**
 * Embed form structure for WCAG 2.2 AA (#1013), in the same style as FormsAccessibilityTest.
 */
class EmbedAccessibilityTest extends TestCase
{
    use InteractsWithEmbedForms;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        config(['myapes.bot_protection.enabled' => false]);
        Notification::fake();
    }

    public function test_the_embed_has_labels_targets_and_reflow_without_a_scroll_trap(): void
    {
        $form = $this->makeLiveEmbed();
        $token = EmbedSessionToken::mint($form, $this->embedOrigin());

        $html = $this->withHeader('Origin', $this->embedOrigin())
            ->get(route('embed.forms.show', [
                'publicKey' => $form->public_key,
                'token' => $token,
                'parent_origin' => $this->embedOrigin(),
            ]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('name="viewport" content="width=device-width, initial-scale=1"', $html);
        $this->assertStringContainsString('for="first_name"', $html);
        $this->assertStringContainsString('for="email"', $html);
        $this->assertStringContainsString('for="description"', $html);
        $this->assertStringContainsString('for="registration_consent"', $html);
        $this->assertStringContainsString('ResizeObserver', $html);
        $this->assertStringContainsString("post('height'", $html);
        $this->assertStringNotContainsString('tabindex="1"', $html);
        $this->assertStringNotContainsString('tabindex="0"', $html);

        $css = (string) file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('min-height: 24px', $css);
        $this->assertStringContainsString('min-width: 24px', $css);
        $this->assertStringContainsString('overflow: visible', $css);
        $this->assertStringContainsString('width: 100%', $css);
        $this->assertStringContainsString('.sg-embed-ticket', $css);
    }

    public function test_errors_are_summarised_with_links_and_focus_moves_to_the_result(): void
    {
        $form = $this->makeLiveEmbed();
        $payload = $this->embedPayload($form, $this->embedOrigin());
        unset($payload['subject']);

        $errors = $this->postEmbed($form, $payload)->assertStatus(422)->getContent();
        $this->assertStringContainsString('id="embed-error-summary"', $errors);
        $this->assertStringContainsString('role="alert"', $errors);
        $this->assertStringContainsString('href="#subject"', $errors);
        $this->assertStringContainsString('summary.focus()', $errors);

        $success = $this->postEmbed($form, $this->embedPayload($form, $this->embedOrigin()))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('id="embed-result"', $success);
        $this->assertStringContainsString('tabindex="-1"', $success);
        $this->assertStringContainsString('role="status"', $success);
        $this->assertStringContainsString('aria-live="polite"', $success);
        $this->assertStringContainsString('result.focus()', $success);
    }
}
