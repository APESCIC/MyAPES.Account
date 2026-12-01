<?php

namespace App\Contracts;

use App\Core\Auth\OidcFlow;
use App\Core\Auth\OidcIdentity;
use Illuminate\Http\RedirectResponse;

interface OidcIdentityProvider
{
    public const REFRESH_TOKEN_SESSION_KEY = 'myapes.oidc.refresh_token';

    public function authorizationRedirect(
        OidcFlow $flow = OidcFlow::StaffLogin,
        bool $forceReauthentication = false,
    ): RedirectResponse;

    public function callbackIdentity(OidcFlow $flow = OidcFlow::StaffLogin): OidcIdentity;

    public function refreshDirectoryIdentity(string $refreshToken): OidcIdentity;

    public function revokeRefreshToken(?string $refreshToken): void;
}
