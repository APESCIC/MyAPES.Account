<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\User;
use App\Core\Extensions\Models\ModuleInstallation;
use App\Core\Forms\FormDefinition;
use App\Core\Forms\FormRegistry;
use App\Core\PluginExtensions\PluginExtensionDefinition;
use App\Core\PluginExtensions\PluginExtensionRegistry;
use App\Services\Admin\FormHubListService;
use App\Services\ModuleInstallationSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Recruitment\Models\RecruitmentForm;
use Plugins\Recruitment\Models\RecruitmentRole;
use Plugins\Recruitment\PluginExtensions\RecruitmentFormsExtension;
use Plugins\Tickets\Models\TicketEmbedForm;
use Plugins\Tickets\PluginExtensions\TicketsFormsExtension;
use Tests\TestCase;

/**
 * Acceptance predicates for per-plugin forms (#1106), issues 01 to 04 (#1100–#1103).
 *
 * The HTTP flows stay in FormSetExtensionTest, RecruitmentPluginFormsListTest,
 * RecruitmentVolunteerFormTest, TicketsPluginFormsListTest and GuestOpenTicketFormTest.
 * This class only checks that those predicates still hold together.
 */
class PerPluginFormsMilestoneCoverageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
    }

    public function test_registry_form_sets_are_shipped(): void
    {
        $extensions = app(PluginExtensionRegistry::class);

        $recruitment = $extensions->get(RecruitmentFormsExtension::KEY);
        $this->assertSame(PluginExtensionDefinition::KIND_FORM_SET, $recruitment->kind);
        $this->assertTrue($recruitment->shipped);
        $this->assertSame('recruitment', $recruitment->hostPlugin);
        $this->assertSame('0.90.0', $recruitment->version);

        $tickets = $extensions->get(TicketsFormsExtension::KEY);
        $this->assertSame(PluginExtensionDefinition::KIND_FORM_SET, $tickets->kind);
        $this->assertTrue($tickets->shipped);
        $this->assertSame('tickets', $tickets->hostPlugin);
        $this->assertSame('0.90.0', $tickets->version);
    }

    public function test_disabling_the_host_hides_its_forms(): void
    {
        $registry = app(FormRegistry::class);

        $this->assertNotNull($registry->find('recruitment.job-application'));
        $this->assertNotNull($registry->find('tickets.open-a-ticket'));

        $this->disableHost('recruitment');

        $this->assertNull($registry->find('recruitment.job-application'));
        $this->assertNotNull($registry->find('tickets.open-a-ticket'));

        $this->disableHost('tickets');

        $this->assertNull($registry->find('tickets.open-a-ticket'));
        $this->assertNotNull($registry->find('core.register'));
        $this->assertNotNull($registry->find('core.bookings'));
    }

    public function test_scoped_lists_include_the_shipped_forms(): void
    {
        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
        $list = app(FormHubListService::class);
        $registry = app(FormRegistry::class);

        $recruitment = $this->keys($list, $registry, $admin, 'recruitment');
        $this->assertContains('recruitment.job-application', $recruitment);
        $this->assertNotContains('tickets.open-a-ticket', $recruitment);

        $tickets = $this->keys($list, $registry, $admin, 'tickets');
        $this->assertContains('tickets.open-a-ticket', $tickets);
        $this->assertNotContains('recruitment.job-application', $tickets);

        $hub = $this->keys($list, $registry, $admin, null);
        $this->assertContains('recruitment.job-application', $hub);
        $this->assertContains('tickets.open-a-ticket', $hub);
    }

    public function test_a_volunteer_form_contributes_draft_then_live(): void
    {
        $role = RecruitmentRole::factory()->open()->category('volunteer')->create();
        $form = RecruitmentForm::query()->create([
            'name' => 'Weekend dog walking',
            'kind' => RecruitmentForm::KIND_VOLUNTEER,
            'public_key' => RecruitmentForm::newPublicKey(),
            'signing_secret' => RecruitmentForm::newSigningSecret(),
            'status' => RecruitmentForm::STATUS_DRAFT,
            'embedding_enabled' => false,
            'recruitment_role_id' => $role->id,
        ]);

        $registry = app(FormRegistry::class);
        $draft = $registry->find($form->registryKey());

        $this->assertNotNull($draft);
        $this->assertSame(FormDefinition::STATUS_DRAFT, $draft->status);
        $this->assertSame('recruitment', $draft->ownerPlugin);
        $this->assertTrue($draft->embeddable);
        $this->assertNull($draft->publicUrl);

        $form->forceFill(['status' => RecruitmentForm::STATUS_LIVE])->save();

        $live = $registry->find($form->registryKey());

        $this->assertNotNull($live);
        $this->assertSame(FormDefinition::STATUS_LIVE, $live->status);
        $this->assertSame(route('recruitment.show', $role), $live->publicUrl);

        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
        $this->assertContains(
            $form->registryKey(),
            $this->keys(app(FormHubListService::class), $registry, $admin, 'recruitment'),
        );
    }

    public function test_pause_status_constants_stop_only_that_copy(): void
    {
        $this->assertSame(FormDefinition::STATUS_DRAFT, RecruitmentForm::STATUS_DRAFT);
        $this->assertSame(FormDefinition::STATUS_LIVE, RecruitmentForm::STATUS_LIVE);
        $this->assertSame(FormDefinition::STATUS_PAUSED, RecruitmentForm::STATUS_PAUSED);
        $this->assertSame(FormDefinition::STATUS_DRAFT, TicketEmbedForm::STATUS_DRAFT);
        $this->assertSame(FormDefinition::STATUS_LIVE, TicketEmbedForm::STATUS_LIVE);
        $this->assertSame(FormDefinition::STATUS_PAUSED, TicketEmbedForm::STATUS_PAUSED);
        $this->assertSame('paused', FormDefinition::STATUS_PAUSED);

        $paused = $this->embedCopy('Shelter website', TicketEmbedForm::STATUS_PAUSED);
        $live = $this->embedCopy('Clinic website', TicketEmbedForm::STATUS_LIVE);

        $this->assertFalse($paused->acceptsSubmissions());
        $this->assertTrue($live->acceptsSubmissions());
        $this->assertFalse($paused->is_active);
        $this->assertTrue($live->is_active);

        $registry = app(FormRegistry::class);
        $this->assertSame(FormDefinition::STATUS_PAUSED, $registry->find('tickets.embed.'.$paused->id)?->status);
        $this->assertSame(FormDefinition::STATUS_LIVE, $registry->find('tickets.embed.'.$live->id)?->status);
        $this->assertSame(FormDefinition::STATUS_LIVE, $registry->find('tickets.open-a-ticket')?->status);

        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
        $keys = $this->keys(app(FormHubListService::class), $registry, $admin, 'tickets');
        $this->assertContains('tickets.open-a-ticket', $keys);
        $this->assertContains('tickets.embed.'.$paused->id, $keys);
        $this->assertContains('tickets.embed.'.$live->id, $keys);
    }

    private function disableHost(string $moduleKey): void
    {
        ModuleInstallation::query()
            ->where('module_key', $moduleKey)
            ->update([
                'enabled' => false,
                'disabled_at' => now(),
                'updated_at' => now(),
            ]);
    }

    /**
     * @return list<string>
     */
    private function keys(
        FormHubListService $list,
        FormRegistry $registry,
        User $admin,
        ?string $ownerPlugin,
    ): array {
        return $list->filtered($registry, $admin, ownerPlugin: $ownerPlugin)
            ->map(static fn (FormDefinition $form): string => $form->key)
            ->all();
    }

    private function embedCopy(string $name, string $status): TicketEmbedForm
    {
        $copy = TicketEmbedForm::query()->create([
            'name' => $name,
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => $status === TicketEmbedForm::STATUS_LIVE,
            'status' => $status,
            'enabled_services' => ['apes-cic'],
            'allowed_origins' => ['https://www.apes.org.uk'],
        ]);

        $copy->syncLegacyActive();
        $copy->save();

        return $copy->refresh();
    }
}
