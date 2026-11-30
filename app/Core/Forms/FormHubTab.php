<?php

namespace App\Core\Forms;

/**
 * Tabs on Admin → Forms detail pages (#991). Embedding is reserved for v0.84.0.
 */
final class FormHubTab
{
    public const OVERVIEW = 'overview';

    public const FIELDS = 'fields';

    public const SPAM = 'spam';

    public const PRIVACY = 'privacy';

    public const SUBMISSIONS = 'submissions';

    public const HISTORY = 'history';

    /** @var list<string> */
    public const STANDARD = [
        self::OVERVIEW,
        self::FIELDS,
        self::SPAM,
        self::PRIVACY,
        self::SUBMISSIONS,
        self::HISTORY,
    ];

    /** @var list<string> */
    public const EXTERNAL_ONLY = [
        self::OVERVIEW,
    ];

    public static function isValid(string $tab): bool
    {
        return in_array($tab, self::STANDARD, true);
    }
}