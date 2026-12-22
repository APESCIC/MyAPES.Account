<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\Forms\CustomForm;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormRegistry;
use App\Services\Forms\DefaultFormInstaller;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Recruitment\Models\RecruitmentForm;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Ready-made default forms (#1152).
 */
class DefaultFormsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        app(DefaultFormInstaller::class)->install();
        $this->admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
    }

    public function test_the_four_default_forms_exist_and_are_marked_default(): void
    {
        $byName = collect(app(FormRegistry::class)->all())->keyBy(
            static fn (FormDefinition $form): string => $form->name,
        );

        foreach (['Open a ticket', 'Book an appointment', 'Volunteer application', 'Contact us'] as $name) {
            $form = $byName->get($name);
            $this->assertNotNull($form, $name);
            $this->assertTrue($form->isDefault, $name);
        }

        $this->assertSame(FormDefinition::TYPE_TICKET, $byName->get('Open a ticket')?->type);
        $this->assertSame(FormDefinition::TYPE_BOOKINGS, $byName->get('Book an appointment')?->type);
        $this->assertSame(FormDefinition::TYPE_RECRUITMENT, $byName->get('Volunteer application')?->type);
        $this->assertSame(FormDefinition::TYPE_CUSTOM, $byName->get('Contact us')?->type);

        $this->actingAs($this->admin)
            ->get(route('admin.forms.index'))
            ->assertOk()
            ->assertSeeText('Open a ticket')
            ->assertSeeText('Book an appointment')
            ->assertSeeText('Volunteer application')
            ->assertSeeText('Contact us')
            ->assertSeeText(__('admin.forms.default_tag'))
            ->assertSeeText(__('admin.forms.make_a_copy'));
    }

    public function test_running_the_installer_twice_does_not_duplicate_defaults(): void
    {
        $installer = app(DefaultFormInstaller::class);
        $installer->install();
        $installer->install();

        $this->assertSame(1, RecruitmentForm::query()->where('name', 'Volunteer application')->count());
        $this->assertSame(1, CustomForm::query()->where('is_default', true)->count());
        $this->assertSame(1, CustomForm::query()->where('name', 'Contact us')->count());
    }

    public function test_default_forms_can_be_paused_but_not_deleted(): void
    {
        $volunteer = RecruitmentForm::query()->where('name', 'Volunteer application')->first();
        $this->assertNotNull($volunteer);

        $this->actingAs($this->admin)
            ->post(route('admin.forms.hub-status', 'tickets.open-a-ticket'))
            ->assertRedirect();
        $this->assertSame(
            FormDefinition::STATUS_PAUSED,
            app(FormRegistry::class)->find('tickets.open-a-ticket')?->status,
        );
        $this->app['auth']->logout();
        $this->get(route('tickets.public.index'))
            ->assertOk()
            ->assertSeeText(__('admin.forms.paused_public'));

        $this->actingAs($this->admin)
            ->post(route('admin.forms.hub-status', 'core.bookings'))
            ->assertRedirect();
        $this->app['auth']->logout();
        $this->get(route('bookings.index'))
            ->assertOk()
            ->assertSeeText(__('admin.forms.paused_public'));

        $this->actingAs($this->admin)
            ->post(route('admin.forms.recruitment.pause', $volunteer->registryKey()))
            ->assertRedirect();
        $this->assertSame(RecruitmentForm::STATUS_PAUSED, $volunteer->fresh()->status);

        $this->actingAs($this->admin)
            ->post(route('admin.forms.hub-status', 'custom.contact-us'))
            ->assertRedirect();
        $this->assertSame(CustomForm::STATUS_PAUSED, CustomForm::query()->where('is_default', true)->value('status'));

        $this->actingAs($this->admin)
            ->delete(route('admin.forms.custom.destroy', 'custom.form.'.CustomForm::query()->where('is_default', true)->value('id')))
            ->assertNotFound();

        $this->assertTrue(CustomForm::query()->where('is_default', true)->exists());
        $this->assertNotNull(app(FormRegistry::class)->find('tickets.open-a-ticket'));
        $this->assertNotNull(app(FormRegistry::class)->find('core.bookings'));
        $this->assertNotNull(app(FormRegistry::class)->find($volunteer->registryKey()));
    }

    public function test_make_a_copy_creates_a_draft_that_can_be_renamed(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.forms.copy', 'custom.contact-us'))
            ->assertRedirect();

        $copy = CustomForm::query()->where('is_default', false)->latest('id')->first();
        $this->assertNotNull($copy);
        $this->assertSame(CustomForm::STATUS_DRAFT, $copy->status);
        $this->assertSame('Copy of Contact us', $copy->name);

        $this->actingAs($this->admin)
            ->put(route('admin.forms.rename', 'custom.form.'.$copy->id), [
                'name' => 'Clinic enquiry',
            ])
            ->assertRedirect();

        $this->assertSame('Clinic enquiry', $copy->fresh()->name);

        $this->actingAs($this->admin)
            ->post(route('admin.forms.copy', 'tickets.open-a-ticket'))
            ->assertRedirect();

        $ticketCopy = TicketEmbedForm::query()->where('name', 'Copy of Open a ticket')->first();
        $this->assertNotNull($ticketCopy);
        $this->assertSame(TicketEmbedForm::STATUS_DRAFT, $ticketCopy->status);

        $volunteer = RecruitmentForm::query()->where('name', 'Volunteer application')->first();
        $this->actingAs($this->admin)
            ->post(route('admin.forms.copy', $volunteer->registryKey()))
            ->assertRedirect();

        $volunteerCopy = RecruitmentForm::query()->where('name', 'Copy of Volunteer application')->first();
        $this->assertNotNull($volunteerCopy);
        $this->assertSame(RecruitmentForm::STATUS_DRAFT, $volunteerCopy->status);
    }
}
