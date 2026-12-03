<?php

namespace App\Core\Auth;

// Shadow and external directory (previously ldap/shadow) modes removed in v0.86.0 (#1036).
enum DirectorySource: string
{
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
                'MYAPES_DIRECTORY_SOURCE must be oidc.',
            );
    }
}
