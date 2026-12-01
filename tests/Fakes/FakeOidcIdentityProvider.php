<?php

namespace Tests\Fakes;

use App\Contracts\OidcIdentityProvider;
use App\Core\Auth\OidcFlow;
use App\Core\Auth\OidcIdentity;
use App\Exceptions\OidcProviderException;
use App\Exceptions\OidcTokenInvalidException;
use Illuminate\Http\RedirectResponse;
use RuntimeException;
use Throwable;

final class FakeOidcIdentityProvider implements OidcIdentityProvider
{
    public ?OidcIdentity $identity = null;

    public ?OidcIdentity $refreshedIdentity = null;

    public ?OidcProviderException $authorizationFailure = null;

    public ?OidcProviderException $callbackFailure = null;

    public ?Throwable $refreshFailure = null;

    public int $authorizationCalls = 0;

    public int $callbackCalls = 0;

    public int $refreshCalls = 0;

    public int $revokeCalls = 0;

    public ?bool $forceReauthentication = null;

    public ?OidcFlow $authorizationFlow = null;

    public ?OidcFlow $callbackFlow = null;

    public string $authorizationUrl = 'https://my.cloudron.apes.org.uk/openid/auth?client_id=test-client';

    public string $issuedRefreshToken = 'fake-refresh-token';

    public function authorizationRedirect(
        OidcFlow $flow = OidcFlow::StaffLogin,
        bool $forceReauthentication = false,
    ): RedirectResponse {
        $this->authorizationCalls++;
        $this->forceReauthentication = $forceReauthentication;
        $this->authorizationFlow = $flow;

        if ($this->authorizationFailure !== null) {
            throw $this->authorizationFailure;
        }

        return redirect()->away($this->authorizationUrl);
    }

    public function callbackIdentity(OidcFlow $flow = OidcFlow::StaffLogin): OidcIdentity
    {
        $this->callbackCalls++;
        $this->callbackFlow = $flow;

        if ($this->callbackFailure !== null) {
            throw $this->callbackFailure;
        }

        session()->put(self::REFRESH_TOKEN_SESSION_KEY, $this->issuedRefreshToken);

        return $this->identity
            ?? throw new RuntimeException('A fake OIDC identity was not configured.');
    }

    public function refreshDirectoryIdentity(string $refreshToken): OidcIdentity
    {
        $this->refreshCalls++;

        if ($this->refreshFailure !== null) {
            throw $this->refreshFailure;
        }

        if ($refreshToken === '' || $refreshToken === 'invalid') {
            throw new OidcTokenInvalidException('OIDC refresh token was rejected.');
        }

        session()->put(self::REFRESH_TOKEN_SESSION_KEY, $refreshToken);

        return $this->refreshedIdentity
            ?? $this->identity
            ?? throw new RuntimeException('A fake OIDC identity was not configured.');
    }

    public function revokeRefreshToken(?string $refreshToken): void
    {
        $this->revokeCalls++;
        session()->forget(self::REFRESH_TOKEN_SESSION_KEY);
    }
}
