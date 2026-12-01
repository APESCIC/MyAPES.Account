<?php

namespace App\Core\Forms;

/**
 * Tabs on Admin → Forms detail pages (#991, embedding #1005).
 */
final class FormHubTab
{
    public const OVERVIEW = 'overview';

    public const FIELDS = 'fields';

    public const SPAM = 'spam';

    public const PRIVACY = 'privacy';

    public const SUBMISSIONS = 'submissions';

    public const HISTORY = 'history';

    public const EMBEDDING = 'embedding';

    /** @var list<string> */
    public const STANDARD = [
        self::OVERVIEW,
        self::FIELDS,
        self::SPAM,
        self::PRIVACY,
        self::SUBMISSIONS,
        self::HISTORY,
        self::EMBEDDING,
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
