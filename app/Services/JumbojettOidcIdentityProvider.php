<?php

namespace App\Services;

use App\Contracts\OidcIdentityProvider;
use App\Core\Auth\OidcFlow;
use App\Core\Auth\OidcIdentity;
use App\Exceptions\OidcProviderException;
use App\Exceptions\OidcTokenInvalidException;
use Illuminate\Http\RedirectResponse;
use Throwable;

class JumbojettOidcIdentityProvider implements OidcIdentityProvider
{
    public function __construct(
        private readonly OidcDiscoveryValidator $discovery,
    ) {}

    public function authorizationRedirect(
        OidcFlow $flow = OidcFlow::StaffLogin,
        bool $forceReauthentication = false,
    ): RedirectResponse {
        try {
            $client = $this->client($flow, $forceReauthentication);
            $authenticated = $client->authenticate();
            $redirect = $client->capturedRedirect();

            if ($authenticated || ! is_string($redirect) || trim($redirect) === '') {
                throw new OidcProviderException('OIDC authorization did not produce a redirect.');
            }

            return redirect()->away($redirect);
        } catch (OidcProviderException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw $this->providerFailure($exception);
        }
    }

    public function callbackIdentity(OidcFlow $flow = OidcFlow::StaffLogin): OidcIdentity
    {
        try {
            $client = $this->client($flow);

            if (! $client->authenticate()) {
                throw new OidcProviderException('OIDC callback did not authenticate an identity.');
            }

            $subject = $this->stringClaim($client->getVerifiedClaims('sub'));
            $userInfo = $client->requestUserInfo();

            if (! is_object($userInfo)) {
                throw new OidcProviderException('OIDC UserInfo response is invalid.');
            }

            $userInfoSubject = $this->stringClaim($userInfo->sub ?? null);

            if ($subject !== null && $userInfoSubject !== null && ! hash_equals($subject, $userInfoSubject)) {
                throw new OidcProviderException('OIDC subject claims do not match.');
            }

            $identity = new OidcIdentity(
                subject: $subject,
                email: $this->stringClaim($userInfo->email ?? null),
                name: $this->stringClaim($userInfo->name ?? null),
                groups: $this->groupClaims($userInfo->groups ?? null),
                preferredUsername: $this->stringClaim($userInfo->preferred_username ?? null),
            );

            $this->storeRefreshToken($client->getRefreshToken());

            return $identity;
        } catch (OidcProviderException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw $this->providerFailure($exception);
        }
    }

    public function refreshDirectoryIdentity(string $refreshToken): OidcIdentity
    {
        try {
            $client = $this->client(OidcFlow::StaffLogin);

            if (! $client->refreshToken($refreshToken)) {
                throw new OidcTokenInvalidException('OIDC refresh token was rejected.');
            }

            $this->storeRefreshToken($client->getRefreshToken() ?: $refreshToken);

            $userInfo = $client->requestUserInfo();

            if (! is_object($userInfo)) {
                throw new OidcProviderException('OIDC UserInfo response is invalid.');
            }

            return new OidcIdentity(
                subject: $this->stringClaim($userInfo->sub ?? null),
                email: $this->stringClaim($userInfo->email ?? null),
                name: $this->stringClaim($userInfo->name ?? null),
                groups: $this->groupClaims($userInfo->groups ?? null),
                preferredUsername: $this->stringClaim($userInfo->preferred_username ?? null),
            );
        } catch (OidcTokenInvalidException $exception) {
            throw $exception;
        } catch (OidcProviderException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            $message = strtolower($exception->getMessage());

            if (str_contains($message, 'invalid_grant')
                || str_contains($message, 'invalid_token')
                || str_contains($message, 'refresh token')) {
                throw new OidcTokenInvalidException(
                    'OIDC refresh token was rejected.',
                    previous: $exception,
                );
            }

            throw $this->providerFailure($exception);
        }
    }

    public function revokeRefreshToken(?string $refreshToken): void
    {
        if ($refreshToken === null || trim($refreshToken) === '') {
            session()->forget(self::REFRESH_TOKEN_SESSION_KEY);

            return;
        }

        try {
            $client = $this->client(OidcFlow::StaffLogin);
            $client->revokeToken($refreshToken, 'refresh_token');
        } catch (Throwable) {
            // Best-effort revocation; the app session is cleared either way.
        }

        session()->forget(self::REFRESH_TOKEN_SESSION_KEY);
    }

    private function storeRefreshToken(mixed $refreshToken): void
    {
        if (! is_string($refreshToken) || trim($refreshToken) === '') {
            session()->forget(self::REFRESH_TOKEN_SESSION_KEY);

            return;
        }

        session()->put(self::REFRESH_TOKEN_SESSION_KEY, $refreshToken);
    }

    private function client(
        OidcFlow $flow,
        bool $forceReauthentication = false,
    ): LaravelOpenIdConnectClient {
        $issuer = $this->requiredString('issuer');
        $clientId = $this->requiredString('client_id');
        $clientSecret = $this->requiredString('client_secret');
        $redirectUri = $this->requiredString('redirect_uri');
        $scopes = config('myapes.oidc.scopes', []);

        if (! is_array($scopes) || $scopes === []) {
            throw new OidcProviderException('OIDC scopes are not configured.');
        }

        $client = new LaravelOpenIdConnectClient($issuer, $clientId, $clientSecret);
        $client->useSessionNamespace($flow->value);
        $client->providerConfigParam($this->discovery->validate($issuer));
        $client->setRedirectURL($redirectUri);
        $client->setCodeChallengeMethod('S256');
        $client->addScope(array_values(array_diff($scopes, ['openid'])));

        if ($forceReauthentication) {
            $client->addAuthParam(['prompt' => 'login']);
        }

        return $client;
    }

    private function requiredString(string $key): string
    {
        $value = config("myapes.oidc.{$key}");

        if (! is_string($value) || trim($value) === '') {
            throw new OidcProviderException("OIDC {$key} is not configured.");
        }

        return trim($value);
    }

    private function stringClaim(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * @return list<string>
     */
    private function groupClaims(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $groups = [];

        foreach ($value as $group) {
            if (! is_string($group)) {
                continue;
            }

            $normalized = strtolower(trim($group));

            if ($normalized === '') {
                continue;
            }

            $groups[$normalized] = $normalized;
        }

        return array_values($groups);
    }

    private function providerFailure(Throwable $exception): OidcProviderException
    {
        return new OidcProviderException(
            'The Cloudron identity provider is temporarily unavailable.',
            previous: $exception,
        );
    }
}
