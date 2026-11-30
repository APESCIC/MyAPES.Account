<?php

namespace Tests\Feature\Forms;

use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormRegistry;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Today's public forms registered in the Forms hub (#989).
 */
class RegisteredFormsTest extends TestCase
{
    use RefreshDatabase;

    private FormRegistry $registry;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->registry = app(FormRegistry::class);
    }

    public function test_todays_forms_appear_with_expected_types_and_links(): void
    {
        $embed = TicketEmbedForm::query()->create([
            'name' => 'Website contact',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://example.org'],
            'spam_score_threshold' => 0.5,
            'confirmation_text' => 'Thanks',
        ]);

        $byKey = collect($this->registry->all())->keyBy(static fn (FormDefinition $form): string => $form->key);

        $openTicket = $byKey->get('tickets.open-a-ticket');
        $this->assertNotNull($openTicket);
        $this->assertSame(FormDefinition::TYPE_TICKET, $openTicket->type);
        $this->assertSame('tickets', $openTicket->ownerPlugin);
        $this->assertSame(route('tickets.public.index'), $openTicket->publicUrl);
        $this->assertFalse($openTicket->external);

        $embedForm = $byKey->get('tickets.embed.'.$embed->id);
        $this->assertNotNull($embedForm);
        $this->assertSame(FormDefinition::TYPE_TICKET, $embedForm->type);
        $this->assertTrue($embedForm->embeddable);
        $this->assertStringContainsString('Website contact', $embedForm->name);

        $register = $byKey->get('core.register');
        $this->assertNotNull($register);
        $this->assertSame(FormDefinition::TYPE_ACCOUNT, $register->type);
        $this->assertSame(route('public.register'), $register->publicUrl);

        $job = $byKey->get('recruitment.job-application');
        $this->assertNotNull($job);
        $this->assertSame(FormDefinition::TYPE_RECRUITMENT, $job->type);
        $this->assertSame('apes-cic', $job->ownerModule);
        $this->assertSame('recruitment', $job->ownerPlugin);
        $this->assertSame(route('recruitment.index'), $job->publicUrl);

        $bookings = $byKey->get('core.bookings');
        $this->assertNotNull($bookings);
        $this->assertSame(FormDefinition::TYPE_EXTERNAL, $bookings->type);
        $this->assertTrue($bookings->external);
        $this->assertSame(route('bookings.index'), $bookings->publicUrl);
        $this->assertNull($bookings->submissionsUrl);

        $staffOnlyKeys = $byKey->keys()->filter(
            static fn (string $key): bool => str_contains($key, 'cases.create')
                || str_contains($key, 'pets.create')
                || str_contains($key, 'consultations.create')
                || str_contains($key, 'clients.create'),
        );
        $this->assertTrue($staffOnlyKeys->isEmpty());
    }
}
