<?php

namespace Tests\Feature\Forms;

use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Tickets\Embed\EmbedToken;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Live / Paused / Draft form status (#994).
 */
class FormStatusTest extends TestCase
{
    use RefreshDatabase;

    private TicketEmbedForm $form;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();

        $this->form = TicketEmbedForm::query()->create([
            'name' => 'Paused fixture',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => false,
            'status' => TicketEmbedForm::STATUS_PAUSED,
            'enabled_services' => ['apes-cic'],
            'allowed_origins' => ['https://www.apes.org.uk'],
        ]);
    }

    public function test_paused_embed_shows_closed_message(): void
    {
        $token = EmbedToken::mint($this->form, 'https://www.apes.org.uk');

        $this->withHeader('Origin', 'https://www.apes.org.uk')
            ->get(route('tickets.embed.show', [
                'publicKey' => $this->form->public_key,
                'token' => $token,
                'parent_origin' => 'https://www.apes.org.uk',
            ]))
            ->assertForbidden()
            ->assertSeeText(__('tickets::embed.inactive'));
    }

    public function test_pause_records_status_in_audit_context_via_hub_action(): void
    {
        $admin = \App\Core\Accounts\User::factory()->accessLevel(\App\Core\Accounts\User::ROLE_ADMIN)->create();
        $this->form->forceFill(['status' => TicketEmbedForm::STATUS_LIVE, 'is_active' => true])->save();

        $this->actingAs($admin)
            ->post(route('admin.forms.ticket-copy.pause', 'tickets.embed.'.$this->form->id))
            ->assertRedirect();

        $this->form->refresh();
        $this->assertSame(TicketEmbedForm::STATUS_PAUSED, $this->form->status);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'admin.forms.ticket_copy_paused',
        ]);
    }
}