<?php

namespace App\Services;

use App\Core\Auth\DirectorySource;
use App\Exceptions\AuthReadinessException;
use App\Support\DirectoryGroupPrefix;
use App\Support\DirectoryImmutableMappings;

// Shadow and external directory paths removed in v0.86.0 (#1036). Only OIDC is supported.
class AuthReadinessChecker
{
    private const ALWAYS_MEMBERED_GROUPS = [
        'myapesaccount.admin',
        'myapesaccount.staff',
    ];

    public function __construct(
        private readonly OidcDiscoveryValidator $discovery,
    ) {}

    public function check(): int
    {
        $source = DirectorySource::configured();

        if ($source === null) {
            throw new AuthReadinessException('directory_source', 'unknown_value');
        }

        $issuer = $this->requiredString('issuer');
        $this->requiredString('client_id');
        $this->requiredString('client_secret');
        $redirectUri = $this->requiredString('redirect_uri');

        $expectedRedirect = rtrim((string) config('app.url'), '/').'/staff/auth/callback';

        if (! hash_equals($expectedRedirect, $redirectUri)) {
            throw new AuthReadinessException('oidc_configuration', 'redirect_uri_mismatch');
        }

        $scopes = config('myapes.oidc.scopes', []);

        if (! is_array($scopes) || array_diff(['openid', 'profile', 'email', 'groups'], $scopes) !== []) {
            throw new AuthReadinessException('oidc_configuration', 'required_scope_missing');
        }

        $metadata = $this->discovery->validate($issuer);

        $groups = $this->configuredGroups();
        $required = array_keys(DirectoryImmutableMappings::all());
        sort($required);

        if ($groups !== $required) {
            throw new AuthReadinessException('directory_groups', 'expected_required_groups');
        }

        $this->discovery->requireGroupsSupport($metadata);

        return count($groups);
    }

    /**
     * @return list<string>
     */
    private function configuredGroups(): array
    {
        $groups = config('myapes.directory.required_groups', []);

        if (! is_array($groups)) {
            return [];
        }

        $filtered = DirectoryGroupPrefix::filterGroups($groups);
        sort($filtered);

        return $filtered;
    }

    private function requiredString(string $key): string
    {
        $value = config("myapes.oidc.{$key}");

        if (! is_string($value) || trim($value) === '') {
            throw new AuthReadinessException('oidc_configuration', "missing_{$key}");
        }

        return trim($value);
    }
}
