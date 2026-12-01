<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Plugins\Tickets\Models\SupportTicket;
use Tests\Feature\Forms\Concerns\InteractsWithEmbedForms;
use Tests\TestCase;

/**
 * Host website stored, filtered and shown to staff (#1014).
 */
class EmbedSourceWebsiteTest extends TestCase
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

    public function test_the_website_is_stored_shown_to_staff_and_filters_submissions(): void
    {
        $form = $this->makeLiveEmbed();
        $admin = User::factory()->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)->create();

        $this->postEmbed($form, $this->embedPayload($form, 'https://www.apes.org.uk', [
            'subject' => 'From the APES site',
            'email' => 'apes@example.com',
        ]))->assertOk();

        $this->postEmbed($form, $this->embedPayload($form, 'https://www.example.org', [
            'subject' => 'From the example site',
            'email' => 'example@example.com',
        ]))->assertOk();

        $example = SupportTicket::query()->where('guest_email', 'example@example.com')->first();
        $this->assertNotNull($example);
        $this->assertSame('www.example.org', $example->embed_source_website);

        $this->actingAs($admin)
            ->get($example->attachmentRecordUrl())
            ->assertOk()
            ->assertSee('Sent from the form on www.example.org', false);

        $key = 'tickets.embed.'.$form->id;
        $filtered = $this->actingAs($admin)
            ->get(route('admin.forms.show', [
                'form' => $key,
                'tab' => 'submissions',
                'website' => 'www.example.org',
            ]))
            ->assertOk();

        $filtered->assertSee('From the example site', false);
        $filtered->assertDontSee('From the APES site', false);
        $filtered->assertSee('for="submission-website"', false);
    }
}
