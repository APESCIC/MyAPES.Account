<?php

namespace App\Core\Auth;

enum DirectorySource: string
{
    case Ldap = 'ldap';
    case Shadow = 'shadow';
    case Oidc = 'oidc';

    public static function configured(): ?self
    {
        $raw = strtolower(trim((string) config('myapes.directory.source', '')));

        return self::tryFrom($raw);
    }

    public static function requireConfigured(): self
    {
        return self::configured()
            ?? throw new \InvalidArgumentException(
                'MYAPES_DIRECTORY_SOURCE must be ldap, shadow or oidc.',
            );
    }
}
