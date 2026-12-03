<?php

namespace Tests\Feature\Auth;

use App\Contracts\OidcIdentityProvider;
use App\Core\Accounts\DirectoryGroup;
use App\Core\Accounts\User;
use App\Core\Auth\Contracts\DirectoryGroupSource;
use App\Core\Auth\OidcIdentity;
use App\Http\Middleware\RevalidateDirectoryAccess;
use App\Services\OidcClaimsGroupSource;
use App\Services\SessionAuthorizationContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeOidcIdentityProvider;
use Tests\TestCase;

/**
 * Coverage across OIDC directory source for callback, revalidation and admin group membership.
 * LDAP and shadow tests removed in v0.86.0 (#1036). Only OIDC is supported.
 */
class DirectorySourceModeCoverageTest extends TestCase
{
    use RefreshDatabase;

    private FakeOidcIdentityProvider $identityProvider;

    private CarbonImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'myapes.directory.source' => 'oidc',
            'myapes.directory.revalidate_seconds' => 300,
            'myapes.directory.revalidate_in_local' => true,
        ]);

        $this->identityProvider = new FakeOidcIdentityProvider;
        $this->app->instance(OidcIdentityProvider::class, $this->identityProvider);
        $this->app->instance(DirectoryGroupSource::class, new OidcClaimsGroupSource);

        $this->now = CarbonImmutable::parse('2026-07-24 16:00:00', 'UTC');
        $this->travelTo($this->now);
    }

    public function test_oidc_callback_grants_student_and_volunteer_roles_from_groups_claim(): void
    {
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
            $this->assertSame([$group], $user->directory_groups);
            $this->post(route('auth.logout'));
        }
    }

    public function test_oidc_revalidation_refreshes_groups_from_oidc_claims(): void
    {
        $user = User::factory()
            ->accessLevel(User::ROLE_STAFF)
            ->cloudronIdentity('oidc-revalidate')
            ->create([
                'email' => 'oidc.revalidate@example.test',
                'directory_groups' => ['myapesaccount.staff'],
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
    }

    public function test_oidc_admin_groups_list_app_role_holders(): void
    {
        Queue::fake();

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
