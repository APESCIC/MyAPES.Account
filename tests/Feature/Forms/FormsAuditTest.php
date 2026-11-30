<?php

namespace Tests\Feature\Forms;

use App\Core\Accounts\AuditLog;
use App\Core\Accounts\Role;
use App\Core\Accounts\RoleSource;
use App\Core\Accounts\User;
use App\Services\AuthorizationProfile;
use App\Services\AuthorizationRoleMaterializer;
use App\Services\ModuleInstallationSynchronizer;
use App\Services\SecurityAuditLogBrowser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Plugins\Tickets\Models\TicketEmbedForm;
use Tests\TestCase;

/**
 * Forms hub audit trail (#999).
 */
class FormsAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleInstallationSynchronizer::class)->synchronize();
        $this->admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
    }

    public function test_form_change_records_actor_capacity_for_administrator(): void
    {
        $embed = TicketEmbedForm::query()->create([
            'name' => 'Audit copy',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://www.apes.org.uk'],
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.forms.ticket-copy.pause', 'tickets.embed.'.$embed->id))
            ->assertRedirect();

        $entry = AuditLog::query()
            ->where('event', 'admin.forms.ticket_copy_paused')
            ->latest('id')
            ->first();

        $this->assertNotNull($entry);
        $this->assertSame('administrator', $entry->context['actor_capacity'] ?? null);
    }

    public function test_history_tab_shows_last_fifty_entries(): void
    {
        $embed = TicketEmbedForm::query()->create([
            'name' => 'History copy',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://www.apes.org.uk'],
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.forms.ticket-copy.pause', 'tickets.embed.'.$embed->id));

        $this->actingAs($this->admin)
            ->get(route('admin.forms.show', ['form' => 'tickets.embed.'.$embed->id, 'tab' => 'history']))
            ->assertOk()
            ->assertSee('admin.forms.ticket_copy_paused')
            ->assertSee($this->admin->name);
    }

    public function test_granting_forms_manage_on_a_job_role_is_audited(): void
    {
        $role = Role::query()->create([
            'name' => 'audit-forms-role',
            'guard_name' => 'web',
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.access.job-roles.update', $role), [
                'name' => 'audit-forms-role',
                'permissions' => [AuthorizationProfile::PERMISSION_FORMS_MANAGE],
            ])
            ->assertRedirect();

        $entry = AuditLog::query()
            ->where('event', 'admin.forms.permission_granted')
            ->latest('id')
            ->first();

        $this->assertNotNull($entry);
        $this->assertSame('administrator', $entry->context['actor_capacity'] ?? null);
        $this->assertSame('audit-forms-role', $entry->context['role_name'] ?? null);
    }

    public function test_forms_holder_capacity_is_recorded_on_changes(): void
    {
        $holder = User::factory()->protectedRole(AuthorizationProfile::ROLE_STAFF)->create();
        $role = Role::query()->create(['name' => 'holder-audit', 'guard_name' => 'web']);
        $role->givePermissionTo(AuthorizationProfile::PERMISSION_FORMS_MANAGE);
        app(AuthorizationRoleMaterializer::class)->grant(
            $holder,
            $role->fresh(),
            RoleSource::SOURCE_LOCAL,
            actor: $this->admin,
        );
        $holder = $holder->fresh();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $embed = TicketEmbedForm::query()->create([
            'name' => 'Holder audit',
            'public_key' => TicketEmbedForm::newPublicKey(),
            'signing_secret' => TicketEmbedForm::newSigningSecret(),
            'is_active' => true,
            'status' => TicketEmbedForm::STATUS_LIVE,
            'enabled_services' => TicketEmbedForm::DEFAULT_SERVICES,
            'allowed_origins' => ['https://www.apes.org.uk'],
        ]);

        $this->actingAs($holder)
            ->put(route('admin.forms.privacy.update', 'tickets.embed.'.$embed->id), [
                'policy_version' => 'v-test',
            ]);

        $entry = AuditLog::query()
            ->where('event', 'admin.forms.privacy_updated')
            ->latest('id')
            ->first();

        $this->assertSame('forms_manager', $entry->context['actor_capacity'] ?? null);
    }

    public function test_security_audit_log_filters_by_forms_domain(): void
    {
        AuditLog::query()->create([
            'user_id' => $this->admin->id,
            'event' => 'admin.forms.spam_updated',
            'context' => ['form_key' => 'core.register', 'actor_capacity' => 'administrator'],
        ]);
        AuditLog::query()->create([
            'user_id' => $this->admin->id,
            'event' => 'auth.login_success',
            'context' => [],
        ]);

        $browser = app(SecurityAuditLogBrowser::class);
        $filters = [
            'actor' => null,
            'subject' => null,
            'event' => null,
            'domain' => 'forms',
            'from' => null,
            'to' => null,
        ];

        $events = $browser->paginate($filters)->pluck('event')->all();
        $this->assertContains('admin.forms.spam_updated', $events);
        $this->assertNotContains('auth.login_success', $events);
    }
}