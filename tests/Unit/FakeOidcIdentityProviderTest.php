<?php

namespace Tests\Unit;

use App\Contracts\OidcIdentityProvider;
use App\Core\Auth\OidcFlow;
use App\Core\Auth\OidcIdentity;
use App\Exceptions\OidcTokenInvalidException;
use Tests\Fakes\FakeOidcIdentityProvider;
use Tests\TestCase;

/**
 * PHPUnit and local MYAPES_DIRECTORY_SOURCE=oidc checks use this fake instead of a
 * real Cloudron OIDC client (Herd has no Cloudron OIDC; decided 23 Nov 2026).
 */
class FakeOidcIdentityProviderTest extends TestCase
{
    public function test_callback_returns_groups_claim_as_userinfo_equivalent(): void
    {
        $provider = new FakeOidcIdentityProvider;
        $provider->identity = new OidcIdentity(
            subject: 'fake-sub',
            email: 'staff@example.test',
            name: 'Fake Staff',
            groups: ['myapesaccount.staff', 'position.staff'],
        );

        $identity = $provider->callbackIdentity(OidcFlow::StaffLogin);

        $this->assertSame(1, $provider->callbackCalls);
        $this->assertSame('fake-sub', $identity->subject);
        $this->assertSame('staff@example.test', $identity->email);
        $this->assertSame(['myapesaccount.staff', 'position.staff'], $identity->groups);
        $this->assertSame(
            'fake-refresh-token',
            session(OidcIdentityProvider::REFRESH_TOKEN_SESSION_KEY),
        );
    }

    public function test_refresh_returns_userinfo_groups_and_keeps_refresh_token(): void
    {
        $provider = new FakeOidcIdentityProvider;
        $provider->refreshedIdentity = new OidcIdentity(
            subject: 'fake-sub',
            email: 'staff@example.test',
            name: 'Fake Staff',
            groups: ['myapesaccount.admin'],
        );

        $identity = $provider->refreshDirectoryIdentity('live-refresh-token');

        $this->assertSame(1, $provider->refreshCalls);
        $this->assertSame(['myapesaccount.admin'], $identity->groups);
        $this->assertSame(
            'live-refresh-token',
            session(OidcIdentityProvider::REFRESH_TOKEN_SESSION_KEY),
        );
    }

    public function test_refresh_rejects_invalid_token(): void
    {
        $provider = new FakeOidcIdentityProvider;
        $provider->identity = new OidcIdentity('sub', 'a@b.test', 'A', ['myapesaccount.staff']);

        $this->expectException(OidcTokenInvalidException::class);
        $provider->refreshDirectoryIdentity('invalid');
    }

    public function test_revoke_clears_refresh_token_from_session(): void
    {
        $provider = new FakeOidcIdentityProvider;
        session()->put(OidcIdentityProvider::REFRESH_TOKEN_SESSION_KEY, 'to-revoke');

        $provider->revokeRefreshToken('to-revoke');

        $this->assertSame(1, $provider->revokeCalls);
        $this->assertNull(session(OidcIdentityProvider::REFRESH_TOKEN_SESSION_KEY));
    }
}
