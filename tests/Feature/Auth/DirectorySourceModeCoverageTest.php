<?php

namespace Tests\Feature\Auth;

use App\Contracts\OidcIdentityProvider;
use App\Core\Accounts\AuditLog;
use App\Core\Accounts\DirectoryGroup;
use App\Core\Accounts\User;
use App\Core\Auth\Contracts\DirectoryGroupSource;
use App\Core\Auth\OidcIdentity;
use App\Exceptions\DirectoryUnavailable;
use App\Http\Middleware\RevalidateDirectoryAccess;
use App\Services\AuditLogger;
use App\Services\LdapGroupSource;
use App\Services\OidcClaimsGroupSource;
use App\Services\SessionAuthorizationContext;
use App\Services\ShadowDirectoryGroupSource;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLdapUserResolver;
use Tests\Fakes\FakeOidcIdentityProvider;
use Tests\TestCase;

/**
 * Gap-fill coverage across ldap / shadow / oidc directory sources for callback,
 * revalidation and admin group membership (issues #1021–#1028).
 */
class DirectorySourceModeCoverageTest extends TestCase
{
    use RefreshDatabase;

    private FakeOidcIdentityProvider $identityProvider;

    private FakeLdapUserResolver $directory;

    private CarbonImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'myapes.directory.revalidate_seconds' => 300,
            'myapes.directory.revalidate_in_local' => true,
            'myapes.roles.staff_groups' => [
                'position.staff',
                'position.students',
                'position.volunteers',
            ],
            'myapes.roles.admin_groups' => ['intranet.administrator'],
            'myapes.roles.superadmin_groups' => ['intranet.superadmin'],
        ]);

        $this->identityProvider = new FakeOidcIdentityProvider;
        $this->directory = new FakeLdapUserResolver;
        $this->app->instance(OidcIdentityProvider::class, $this->identityProvider);
        $this->app->instance(\App\Services\LdapUserResolver::class, $this->directory);

        $this->now = CarbonImmutable::parse('2026-07-24 16:00:00', 'UTC');
        $this->travelTo($this->now);
    }

    public function test_shadow_callback_keeps_ldap_groups_and_audits_oidc_mismatch_counts(): void
    {
        $this->bindShadowSource();

        $this->directory->groups = ['myapesaccount.staff'];
        $this->identityProvider->identity = new OidcIdentity(
            subject: 'shadow-staff',
            email: 'shadow.staff@example.test',
            name: 'Shadow Staff',
            groups: ['myapesaccount.admin'],
        );

        $this->get(route('staff.auth.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $user = User::query()->where('email', 'shadow.staff@example.test')->sole();
        $this->assertSame(User::ROLE_STAFF, $user->accessLevel());
        $this->assertSame(['myapesaccount.staff'], $user->ldap_groups);
        $this->assertSame(['shadow.staff@example.test'], $this->directory->resolvedEmails);

        $audit = AuditLog::query()->where('event', 'auth.directory_shadow_mismatch')->first();
        $this->assertNotNull($audit);
        $this->assertSame(1, $audit->context['ldap_group_count'] ?? null);
        $this->assertSame(1, $audit->context['oidc_group_count'] ?? null);
        $this->assertArrayNotHasKey('groups', $audit->context);
    }

    public function test_oidc_callback_grants_student_and_volunteer_roles_from_groups_claim(): void
    {
        $this->bindOidcSource();

        foreach ([
            'student' => ['myapesaccount.student', User::ROLE_STUDENT],
            'volunteer' => ['myapesaccount.volunteer', User::ROLE_VOLUNTEER],
        ] as $label => [$group, $role]) {
            $this->identityProvider->identity = new OidcIdentity(
                subject: "oidc-{$label}",
                email: "oidc.{$label}@example.test",
                name: "OIDC {$label}",
                groups: [$group],
            );

            $this->get(route('staff.auth.callback'))
                ->assertRedirect(route('dashboard'));

            $user = User::query()->where('email', "oidc.{$label}@example.test")->sole();
            $this->assertSame($role, $user->accessLevel(), $label);
            $this->assertSame([$group], $user->ldap_groups);
            $this->post(route('auth.logout'));
        }

        $this->assertSame([], $this->directory->resolvedEmails);
    }

    public function test_ldap_callback_still_ignores_oidc_groups_claim(): void
    {
        config(['myapes.directory.source' => 'ldap']);
        $this->app->instance(DirectoryGroupSource::class, new LdapGroupSource($this->directory));

        $this->directory->groups = ['myapesaccount.staff'];
        $this->identityProvider->identity = new OidcIdentity(
            subject: 'ldap-staff',
            email: 'ldap.staff@example.test',
            name: 'LDAP Staff',
            groups: ['myapesaccount.admin'],
        );

        $this->get(route('staff.auth.callback'))
            ->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'ldap.staff@example.test')->sole();
        $this->assertSame(User::ROLE_STAFF, $user->accessLevel());
        $this->assertSame(['myapesaccount.staff'], $user->ldap_groups);
        $this->assertDatabaseMissing('audit_logs', [
            'event' => 'auth.directory_shadow_mismatch',
        ]);
    }

    public function test_shadow_revalidation_uses_ldap_roles_and_still_refreshes_userinfo(): void
    {
        $this->bindShadowSource();

        $user = User::factory()
            ->accessLevel(User::ROLE_STAFF)
            ->cloudronIdentity('shadow-revalidate')
            ->create([
                'email' => 'shadow.revalidate@example.test',
                'ldap_groups' => ['myapesaccount.staff'],
            ]);

        $this->directory->groups = ['myapesaccount.admin'];
        $this->identityProvider->refreshedIdentity = new OidcIdentity(
            subject: 'shadow-revalidate',
            email: $user->email,
            name: $user->name,
            groups: ['myapesaccount.staff'],
        );

        $this->actingAs($user)
            ->withSession($this->oidcContext($user, $this->now->subSeconds(300)->timestamp) + [
                OidcIdentityProvider::REFRESH_TOKEN_SESSION_KEY => 'shadow-refresh',
            ])
            ->get(route('admin.index'))
            ->assertOk();

        $this->assertSame(1, $this->identityProvider->refreshCalls);
        $this->assertSame(User::ROLE_ADMIN, $user->fresh()->accessLevel());
        $this->assertSame(['shadow.revalidate@example.test'], $this->directory->resolvedEmails);
    }

    public function test_oidc_revalidation_does_not_call_ldap(): void
    {
        $this->bindOidcSource();
        $this->directory->failure = new DirectoryUnavailable('LDAP must not be contacted.');

        $user = User::factory()
            ->accessLevel(User::ROLE_STAFF)
            ->cloudronIdentity('oidc-revalidate')
            ->create([
                'email' => 'oidc.revalidate@example.test',
                'ldap_groups' => ['myapesaccount.staff'],
            ]);

        $this->identityProvider->refreshedIdentity = new OidcIdentity(
            subject: 'oidc-revalidate',
            email: $user->email,
            name: $user->name,
            groups: ['myapesaccount.admin'],
        );

        $this->actingAs($user)
            ->withSession($this->oidcContext($user, $this->now->subSeconds(300)->timestamp) + [
                OidcIdentityProvider::REFRESH_TOKEN_SESSION_KEY => 'oidc-refresh',
            ])
            ->get(route('admin.index'))
            ->assertOk();

        $this->assertSame(User::ROLE_ADMIN, $user->fresh()->accessLevel());
        $this->assertSame([], $this->directory->resolvedEmails);
    }

    public function test_shadow_admin_groups_still_query_ldap_members(): void
    {
        $this->bindShadowSource();
        Queue::fake();

        $this->directory->membersByGroup = [
            'myapesaccount.staff' => [
                new \App\Core\Auth\DirectoryUserProfile(
                    email: 'ldap.member@example.test',
                    name: 'LDAP Member',
                    jobTitle: 'Coordinator',
                    workPhone: null,
                    groups: ['myapesaccount.staff'],
                ),
            ],
        ];

        $admin = User::factory()
            ->accessLevel(User::ROLE_ADMIN)
            ->create();
        $group = DirectoryGroup::query()
            ->where('name', 'myapesaccount.staff')
            ->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.groups.show', $group))
            ->assertOk()
            ->assertSee('LDAP Member')
            ->assertSee('ldap.member@example.test')
            ->assertDontSee(__('admin.access.membership_from_app_roles_after_cloudron_sign_in'));
    }

    public function test_oidc_admin_groups_list_app_roles_without_ldap(): void
    {
        $this->bindOidcSource();
        Queue::fake();
        $this->directory->failure = new DirectoryUnavailable('LDAP must not be contacted.');

        $admin = User::factory()->accessLevel(User::ROLE_ADMIN)->create();
        User::factory()
            ->accessLevel(User::ROLE_STAFF)
            ->cloudronIdentity('oidc-listed-staff')
            ->create([
                'name' => 'Listed OIDC Staff',
                'email' => 'listed.oidc@example.test',
            ]);
        $group = DirectoryGroup::query()
            ->where('name', 'myapesaccount.staff')
            ->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.groups.show', $group))
            ->assertOk()
            ->assertSee('Listed OIDC Staff')
            ->assertSee(__('admin.access.membership_from_app_roles_after_cloudron_sign_in'));
    }

    private function bindOidcSource(): void
    {
        config(['myapes.directory.source' => 'oidc']);
        $this->app->instance(DirectoryGroupSource::class, new OidcClaimsGroupSource);
    }

    private function bindShadowSource(): void
    {
        config(['myapes.directory.source' => 'shadow']);
        $this->app->instance(
            DirectoryGroupSource::class,
            new ShadowDirectoryGroupSource(
                new LdapGroupSource($this->directory),
                new OidcClaimsGroupSource,
                app(AuditLogger::class),
            ),
        );
    }

    /**
     * @return array<string, int|string>
     */
    private function oidcContext(User $user, int $validatedAt): array
    {
        $user->refresh();

        return [
            'myapes.authentication_method' => 'cloudron_oidc',
            'myapes.authorization_epoch' => $user->authorization_epoch,
            RevalidateDirectoryAccess::SESSION_KEY => $validatedAt,
            SessionAuthorizationContext::DIRECTORY_GENERATION_KEY => 0,
        ];
    }
}
