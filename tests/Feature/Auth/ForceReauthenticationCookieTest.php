<?php

namespace Tests\Feature\Auth;

use App\Contracts\OidcIdentityProvider;
use App\Core\Accounts\User;
use App\Core\Auth\OidcIdentity;
use App\Exceptions\OidcProviderException;
use App\Http\Cookies\OidcReauthenticationCookie;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\Fakes\FakeOidcIdentityProvider;
use Tests\TestCase;

class ForceReauthenticationCookieTest extends TestCase
{
    use RefreshDatabase;

    private FakeOidcIdentityProvider $identityProvider;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'myapes.directory.source' => 'oidc',
            'session.secure' => true,
            'session.domain' => null,
        ]);

        $this->identityProvider = new FakeOidcIdentityProvider;
        $this->app->instance(OidcIdentityProvider::class, $this->identityProvider);
    }

    public function test_explicit_oidc_logout_sets_an_encrypted_year_long_secure_marker(): void
    {
        $now = CarbonImmutable::parse('2026-07-24 16:30:00', 'UTC');
        $this->travelTo($now);
        $user = User::factory()
            ->accessLevel(User::ROLE_STAFF)
            ->cloudronIdentity('directory-user')
            ->create(['directory_groups' => ['position.staff']]);

        $response = $this
            ->actingAs($user)
            ->post(route('auth.logout'));

        $response->assertRedirect(route('home'));
        $response->assertCookie(OidcReauthenticationCookie::NAME, '1');
        $this->assertGuest();

        $cookie = $response->getCookie(OidcReauthenticationCookie::NAME, false);
        $this->assertInstanceOf(Cookie::class, $cookie);
        $this->assertNotSame('1', $cookie->getValue());
        $this->assertSame('/staff/auth', $cookie->getPath());
        $this->assertNull($cookie->getDomain());
        $this->assertTrue($cookie->isSecure());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame(Cookie::SAMESITE_LAX, $cookie->getSameSite());
        $this->assertEqualsWithDelta(
            $now->addYear()->timestamp,
            $cookie->getExpiresTime(),
            2,
        );
    }

    public function test_public_logout_does_not_set_the_oidc_marker(): void
    {
        $user = User::factory()
            ->accessLevel(User::ROLE_SERVICE_USER)
            ->create([
                'oidc_sub' => null,
                'identity_type' => User::IDENTITY_LOCAL,
            ]);

        $response = $this
            ->actingAs($user)
            ->post(route('auth.logout'));

        $response->assertRedirect(route('home'));
        $response->assertCookieMissing(OidcReauthenticationCookie::NAME);
        $this->assertGuest();
    }

    public function test_marker_requests_forced_provider_authentication_and_survives_an_abandoned_flow(): void
    {
        $response = $this
            ->withCookie(OidcReauthenticationCookie::NAME, '1')
            ->get(route('staff.auth.login'));

        $response->assertRedirect($this->identityProvider->authorizationUrl);
        $response->assertCookieMissing(OidcReauthenticationCookie::NAME);
        $this->assertTrue($this->identityProvider->forceReauthentication);
        $this->assertSame(1, $this->identityProvider->authorizationCalls);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'auth.oidc_reauthentication_required',
        ]);
    }

    public function test_successful_callback_clears_the_marker_using_the_matching_path(): void
    {
        $this->identityProvider->identity = new OidcIdentity(
            subject: 'successful-subject',
            email: 'staff@example.com',
            name: 'Staff Member',
            groups: ['myapesaccount.staff'],
        );

        $response = $this
            ->withCookie(OidcReauthenticationCookie::NAME, '1')
            ->get(route('staff.auth.callback'));

        $response->assertRedirect(route('dashboard'));
        $response->assertCookieExpired(OidcReauthenticationCookie::NAME);

        $cookie = $response->getCookie(OidcReauthenticationCookie::NAME, false);
        $this->assertInstanceOf(Cookie::class, $cookie);
        $this->assertSame('/staff/auth', $cookie->getPath());
    }

    public function test_directory_failure_does_not_clear_the_marker(): void
    {
        // Simulate provider unavailable (503) during callback — cookie must not be cleared.
        $this->identityProvider->callbackFailure = new OidcProviderException('provider unavailable');

        $response = $this
            ->withCookie(OidcReauthenticationCookie::NAME, '1')
            ->get(route('staff.auth.callback'));

        $response->assertStatus(503);
        $response->assertCookieMissing(OidcReauthenticationCookie::NAME);
        $this->assertGuest();
    }
}

