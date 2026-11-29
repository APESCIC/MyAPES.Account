<?php

namespace App\Services\ProfileMatching;

use App\Core\Accounts\User;

/**
 * A scored profile-only candidate from ProfileMatchingService (#955).
 */
final class MatchCandidate
{
    public const STRENGTH_EXACT = 'exact';

    public const STRENGTH_PARTIAL = 'partial';

    /**
     * @param  list<string>  $matchedFields
     */
    public function __construct(
        public readonly User $user,
        public readonly string $strength,
        public readonly int $score,
        public readonly array $matchedFields,
    ) {}

    public function isExact(): bool
    {
        return $this->strength === self::STRENGTH_EXACT;
    }

    public function isPartial(): bool
    {
        return $this->strength === self::STRENGTH_PARTIAL;
    }
}
