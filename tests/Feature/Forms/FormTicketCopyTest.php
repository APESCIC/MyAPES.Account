<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\Forms\FormRegistry;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Ticket form copies from the Forms hub (#993).
 */
class FormTicketCopyTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
    }

    public function test_admin_can_copy_open_a_ticket_and_see_it_in_the_list(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.forms.copy', 'tickets.open-a-ticket'), [
                'name' => 'Shelter website copy',
                'enabled_services' => ['shelter-rescue'],
                'confirmation_text' => 'Thanks — we will reply by email.',
            ])
            ->assertRedirect();

        $copy = TicketEmbedForm::query()->where('name', 'Shelter website copy')->first();
        $this->assertNotNull($copy);

        $keys = collect(app(FormRegistry::class)->all())->pluck('key');
        $this->assertTrue($keys->contains('tickets.embed.'.$copy->id));

        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', 'tickets.embed.'.$copy->id))
            ->assertOk()
            ->assertSeeText('Shelter website copy')
            ->assertDontSeeText(__('admin.forms.copies.copy_button'));
    }

    public function test_deleting_a_copy_soft_deletes_and_tickets_show_deleted_label(): void
    {
        $form = TicketEmbedForm::query()->create([
            'name' => 'To delete',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'enabled_services' => ['apes-cic'],
            'allowed_origins' => ['https://www.apes.org.uk'],
        ]);

        $ticket = SupportTicket::query()->create([
            'sub_core_key' => 'apes-cic',
            'service_area' => 'general',
            'subject' => 'From embed',
            'description' => 'Test',
            'status' => 'open',
            'priority' => 'medium',
            'embed_form_id' => $form->id,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.forms.ticket-copy.destroy', 'tickets.embed.'.$form->id), [
                'confirm_name' => 'To delete',
            ])
            ->assertRedirect(route('admin.forms.index'));

        $this->assertSoftDeleted('ticket_embed_forms', ['id' => $form->id]);

        $ticket->refresh()->load('embedForm');
        $this->assertSame(
            __('tickets::forms.deleted_copy_named', ['name' => 'To delete']),
            $ticket->embedFormDisplayName(),
        );
    }
}