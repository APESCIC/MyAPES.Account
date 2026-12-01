<?php

namespace Tests\Feature\Auth;

use App\Contracts\OidcIdentityProvider;
use App\Core\Accounts\AuditLog;
use App\Core\Accounts\User;
use App\Core\Auth\OidcIdentity;
use App\Http\Middleware\EnsureRecentStepUp;
use App\Services\AuditLogger;
use App\Services\AuthorizationProfile;
use App\Services\LdapGroupResolver;
use App\Services\LdapUserResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Fakes\FakeLdapGroupResolver;
use Tests\Fakes\FakeLdapUserResolver;
use Tests\Fakes\FakeOidcIdentityProvider;
use Tests\TestCase;

class OidcSessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const ISSUER = 'https://my.cloudron.apes.org.uk/openid';

    private const DISCOVERY = 'https://my.cloudron.apes.org.uk/.well-known/openid-configuration';

    private FakeOidcIdentityProvider $identityProvider;

    private FakeLdapGroupResolver $directory;

    private FakeLdapUserResolver $directoryUsers;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'myapes.oidc.issuer' => self::ISSUER,
            'myapes.oidc.client_id' => 'test-client-id',
            'myapes.oidc.client_secret' => 'test-client-secret',
            'myapes.oidc.redirect_uri' => 'https://myaccount.myapes.me.uk/staff/auth/callback',
            'myapes.oidc.scopes' => ['openid', 'profile', 'email', 'groups'],
            'myapes.roles.staff_groups' => ['position.staff'],
            'myapes.roles.admin_groups' => ['intranet.administrator'],
            'myapes.roles.superadmin_groups' => ['intranet.superadmin'],
        ]);

        $this->identityProvider = new FakeOidcIdentityProvider;
        $this->directory = new FakeLdapGroupResolver;
        $this->directoryUsers = new FakeLdapUserResolver;

        $this->app->instance(OidcIdentityProvider::class, $this->identityProvider);
        $this->app->instance(LdapGroupResolver::class, $this->directory);
        $this->app->instance(LdapUserResolver::class, $this->directoryUsers);
    }

    public function test_callback_rejects_mismatched_state_from_real_provider(): void
    {
        $this->app->forgetInstance(OidcIdentityProvider::class);

        Http::preventStrayRequests();
        Http::fake([
            self::DISCOVERY => Http::response($this->discoveryMetadata()),
        ]);

        $login = $this->get(route('staff.auth.login'));
        $login->assertRedirect();
        $this->assertNotEmpty(session('myapes.oidc.openid_connect_state'));
        $this->assertNotEmpty(session('myapes.oidc.openid_connect_nonce'));
        $this->assertNotEmpty(session('myapes.oidc.openid_connect_code_verifier'));

        $this->get(route('staff.auth.callback', [
            'state' => 'forged-or-replayed-state',
            'code' => 'unused-authorization-code',
        ]))->assertStatus(503);

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'auth.oidc_provider_unavailable',
        ]);
    }

    public function test_callback_rejects_missing_state_after_pkce_session_is_started(): void
    {
        $this->app->forgetInstance(OidcIdentityProvider::class);

        Http::preventStrayRequests();
        Http::fake([
            self::DISCOVERY => Http::response($this->discoveryMetadata()),
        ]);

        $this->get(route('staff.auth.login'))->assertRedirect();

        $this->get(route('staff.auth.callback', [
            'code' => 'unused-authorization-code',
        ]))->assertStatus(503);

        $this->assertGuest();
    }

    public function test_successful_login_regenerates_session_id_and_redacts_tokens_from_audits(): void
    {
        $this->directory->groups = ['myapesaccount.staff'];
        $this->directoryUsers->groups = ['myapesaccount.staff'];
        $this->identityProvider->identity = new OidcIdentity(
            subject: 'security-login-sub',
            email: 'security.login@example.test',
            name: 'Security Login',
            groups: ['myapesaccount.staff'],
        );
        $this->identityProvider->issuedRefreshToken = 'must-not-appear-in-audit';

        $this->withSession(['probe' => 'before-login']);
        $sessionBefore = session()->getId();

        $response = $this->get(route('staff.auth.callback'));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertNotSame($sessionBefore, session()->getId());
        $this->assertSame(
            'must-not-appear-in-audit',
            session(OidcIdentityProvider::REFRESH_TOKEN_SESSION_KEY),
        );

        $loginAudit = AuditLog::query()->where('event', 'auth.login_success')->sole();
        $this->assertSame(1, $loginAudit->context['group_count'] ?? null);
        $this->assertArrayNotHasKey('groups', $loginAudit->context);
        $this->assertArrayNotHasKey('refresh_token', $loginAudit->context);
        $this->assertArrayNotHasKey('access_token', $loginAudit->context);
        $this->assertArrayNotHasKey('id_token', $loginAudit->context);
        $this->assertStringNotContainsString(
            'must-not-appear-in-audit',
            (string) json_encode($loginAudit->context),
        );
    }

    public function test_step_up_callback_regenerates_session_id(): void
    {
        $admin = User::factory()
            ->protectedRole(AuthorizationProfile::ROLE_ADMINISTRATOR)
            ->cloudronIdentity('security-stepup-sub')
            ->create([
                'email' => 'security.stepup@example.test',
                'ldap_groups' => ['myapesaccount.admin'],
            ]);

        $this->directory->groups = ['myapesaccount.admin'];
        $this->directoryUsers->groups = ['myapesaccount.admin'];
        $this->identityProvider->identity = new OidcIdentity(
            subject: 'security-stepup-sub',
            email: $admin->email,
            name: $admin->name,
            groups: ['myapesaccount.admin'],
        );

        $this->actingAs($admin)
            ->withSession([
                EnsureRecentStepUp::OIDC_STEP_UP_SESSION_KEY => [
                    'user_id' => $admin->id,
                    'oidc_sub' => 'security-stepup-sub',
                ],
                'url.intended' => route('dashboard'),
            ]);

        $sessionBefore = session()->getId();

        $this->get(route('staff.auth.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertNotSame($sessionBefore, session()->getId());
        $this->assertNotNull(session('auth.password_confirmed_at'));
    }

    public function test_logout_revokes_refresh_token_then_clears_session(): void
    {
        $user = User::factory()
            ->accessLevel(User::ROLE_STAFF)
            ->cloudronIdentity('security-logout-sub')
            ->create(['ldap_groups' => ['position.staff']]);

        $response = $this
            ->actingAs($user)
            ->withSession([
                OidcIdentityProvider::REFRESH_TOKEN_SESSION_KEY => 'logout-refresh-token',
            ])
            ->post(route('auth.logout'));

        $response->assertRedirect(route('home'));
        $this->assertGuest();
        $this->assertSame(1, $this->identityProvider->revokeCalls);
        $this->assertNull(session(OidcIdentityProvider::REFRESH_TOKEN_SESSION_KEY));
    }

    public function test_audit_logger_redacts_oidc_tokens_groups_and_claims(): void
    {
        app(AuditLogger::class)->record('auth.test_redaction', context: [
            'reason' => 'safe',
            'group_count' => 2,
            'groups' => ['myapesaccount.staff', 'secret-group'],
            'refresh_token' => 'rt-secret',
            'access_token' => 'at-secret',
            'id_token' => 'idt-secret',
            'claims' => ['sub' => 'x'],
            'nested' => [
                'token' => 'nested-secret',
                'ok' => true,
            ],
        ]);

        $audit = AuditLog::query()->where('event', 'auth.test_redaction')->sole();

        $this->assertSame('safe', $audit->context['reason'] ?? null);
        $this->assertSame(2, $audit->context['group_count'] ?? null);
        $this->assertArrayNotHasKey('groups', $audit->context);
        $this->assertArrayNotHasKey('refresh_token', $audit->context);
        $this->assertArrayNotHasKey('access_token', $audit->context);
        $this->assertArrayNotHasKey('id_token', $audit->context);
        $this->assertArrayNotHasKey('claims', $audit->context);
        $this->assertSame(['ok' => true], $audit->context['nested'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    private function discoveryMetadata(): array
    {
        return [
            'issuer' => self::ISSUER,
            'authorization_endpoint' => self::ISSUER.'/auth',
            'token_endpoint' => self::ISSUER.'/token',
            'userinfo_endpoint' => self::ISSUER.'/me',
            'jwks_uri' => self::ISSUER.'/jwks',
            'response_types_supported' => ['code'],
            'grant_types_supported' => ['authorization_code'],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['client_secret_basic'],
            'id_token_signing_alg_values_supported' => ['RS256', 'EdDSA'],
            'scopes_supported' => ['openid', 'profile', 'email', 'groups'],
        ];
    }
}
