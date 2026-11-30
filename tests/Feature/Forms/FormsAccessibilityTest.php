<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Forms hub WCAG 2.2 AA structure (#1000).
 */
class FormsAccessibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
    }

    public function test_list_page_has_table_headers_and_labelled_filters(): void
    {
        $html = $this->actingAs($this->admin)
            ->get(route('admin.forms.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-forms-hub', $html);
        $this->assertStringContainsString('data-forms-filters', $html);
        $this->assertStringContainsString('for="forms-q"', $html);
        $this->assertStringContainsString('<th scope="col">', $html);
        $this->assertMatchesRegularExpression('/<caption[\s>]/', $html) || $this->assertStringContainsString('id="forms-results-heading"', $html);
    }

    public function test_show_page_has_subnav_and_section_headings(): void
    {
        $embed = TicketEmbedForm::query()->create([
            'name' => 'A11y copy',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://www.apes.org.uk'],
        ]);

        $html = $this->actingAs($this->admin)
            ->get(route('admin.forms.show', 'tickets.embed.'.$embed->id))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('aria-label="'.__('admin.forms.tabs.label').'"', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('id="form-overview-heading"', $html);
        $this->assertStringContainsString('for="copy-name"', $html);
    }
}