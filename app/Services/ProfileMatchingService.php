<?php

namespace App\Services;

use App\Core\Accounts\User;
use App\Core\Accounts\UserProfile;
use App\Services\ProfileMatching\MatchCandidate;
use App\Support\ProfileIdentityNormaliser;
use Illuminate\Support\Collection;

/**
 * Find likely profile-only matches for registration and staff linking (#955).
 *
 * Exact auto-link requires DOB + postcode + address line 1. Weaker overlaps
 * are partial suggestions for the staff review queue. Never returns an account
 * that already has sign-in (active or invited).
 */
final class ProfileMatchingService
{
    private const FIELD_WEIGHTS = [
        'date_of_birth' => 40,
        'postcode' => 30,
        'address_line_1' => 30,
        'first_name' => 10,
        'last_name' => 10,
        'email' => 15,
        'mobile_number' => 15,
    ];

    /**
     * @param  array{
     *     first_name?: ?string,
     *     last_name?: ?string,
     *     date_of_birth?: mixed,
     *     postcode?: ?string,
     *     address_line_1?: ?string,
     *     email?: ?string,
     *     mobile_number?: ?string
     * }  $input
     * @return Collection<int, MatchCandidate>
     */
    public function findCandidates(array $input, ?int $excludeUserId = null): Collection
    {
        $needle = $this->normaliseInput($input);

        if ($this->isEmptyNeedle($needle)) {
            return collect();
        }

        $query = User::query()
            ->where('account_state', User::ACCOUNT_STATE_PROFILE_ONLY)
            ->whereNull('suspended_at')
            ->with('profile');

        if ($excludeUserId !== null) {
            $query->whereKeyNot($excludeUserId);
        }

        /** @var Collection<int, MatchCandidate> $candidates */
        $candidates = collect();

        foreach ($query->cursor() as $user) {
            if (! $user instanceof User || ! $user->isProfileOnly() || $user->canAuthenticateLocally()) {
                continue;
            }

            $profile = $user->profile;
            if (! $profile instanceof UserProfile) {
                continue;
            }

            $candidate = $this->score($user, $profile, $needle);
            if ($candidate !== null) {
                $candidates->push($candidate);
            }
        }

        return $candidates
            ->sortByDesc(static fn (MatchCandidate $c): array => [$c->isExact() ? 1 : 0, $c->score])
            ->values();
    }

    /**
     * @param  array{
     *     first_name?: ?string,
     *     last_name?: ?string,
     *     date_of_birth?: mixed,
     *     postcode?: ?string,
     *     address_line_1?: ?string,
     *     email?: ?string,
     *     mobile_number?: ?string
     * }  $input
     */
    public function findExact(array $input, ?int $excludeUserId = null): ?MatchCandidate
    {
        return $this->findCandidates($input, $excludeUserId)
            ->first(static fn (MatchCandidate $c): bool => $c->isExact());
    }

    /**
     * @param  array{
     *     first_name?: ?string,
     *     last_name?: ?string,
     *     date_of_birth?: mixed,
     *     postcode?: ?string,
     *     address_line_1?: ?string,
     *     email?: ?string,
     *     mobile_number?: ?string
     * }  $input
     * @return Collection<int, MatchCandidate>
     */
    public function findPartial(array $input, ?int $excludeUserId = null): Collection
    {
        return $this->findCandidates($input, $excludeUserId)
            ->filter(static fn (MatchCandidate $c): bool => $c->isPartial())
            ->values();
    }

    /**
     * @param  array{
     *     first_name?: ?string,
     *     last_name?: ?string,
     *     date_of_birth?: mixed,
     *     postcode?: ?string,
     *     address_line_1?: ?string,
     *     email?: ?string,
     *     mobile_number?: ?string
     * }  $input
     * @return array{
     *     first_name: string,
     *     last_name: string,
     *     date_of_birth: ?string,
     *     postcode: ?string,
     *     address_line_1: string,
     *     email: ?string,
     *     mobile_number: ?string
     * }
     */
    public function normaliseInput(array $input): array
    {
        return [
            'first_name' => ProfileIdentityNormaliser::name($input['first_name'] ?? null),
            'last_name' => ProfileIdentityNormaliser::name($input['last_name'] ?? null),
            'date_of_birth' => ProfileIdentityNormaliser::dateOfBirth($input['date_of_birth'] ?? null),
            'postcode' => ProfileIdentityNormaliser::postcode($input['postcode'] ?? null),
            'address_line_1' => ProfileIdentityNormaliser::addressLine($input['address_line_1'] ?? null),
            'email' => ProfileIdentityNormaliser::email($input['email'] ?? null),
            'mobile_number' => ProfileIdentityNormaliser::mobile($input['mobile_number'] ?? null),
        ];
    }

    /**
     * @param  array{
     *     first_name: string,
     *     last_name: string,
     *     date_of_birth: ?string,
     *     postcode: ?string,
     *     address_line_1: string,
     *     email: ?string,
     *     mobile_number: ?string
     * }  $needle
     */
    private function score(User $user, UserProfile $profile, array $needle): ?MatchCandidate
    {
        $haystack = [
            'first_name' => ProfileIdentityNormaliser::name($profile->first_name),
            'last_name' => ProfileIdentityNormaliser::name($profile->last_name),
            'date_of_birth' => ProfileIdentityNormaliser::dateOfBirth($profile->date_of_birth),
            'postcode' => ProfileIdentityNormaliser::postcode($profile->postcode),
            'address_line_1' => ProfileIdentityNormaliser::addressLine($profile->address_line_1),
            'email' => ProfileIdentityNormaliser::email($user->email),
            'mobile_number' => ProfileIdentityNormaliser::mobile($profile->mobile_number ?: $profile->phone),
        ];

        $matched = [];
        $score = 0;

        foreach (self::FIELD_WEIGHTS as $field => $weight) {
            $left = $needle[$field] ?? null;
            $right = $haystack[$field] ?? null;
            if ($left === null || $left === '' || $right === null || $right === '') {
                continue;
            }

            if ($left === $right) {
                $matched[] = $field;
                $score += $weight;
            }
        }

        if ($matched === []) {
            return null;
        }

        $exactTriple = in_array('date_of_birth', $matched, true)
            && in_array('postcode', $matched, true)
            && in_array('address_line_1', $matched, true);

        return new MatchCandidate(
            user: $user,
            strength: $exactTriple ? MatchCandidate::STRENGTH_EXACT : MatchCandidate::STRENGTH_PARTIAL,
            score: $score,
            matchedFields: $matched,
        );
    }

    /**
     * @param  array{
     *     first_name: string,
     *     last_name: string,
     *     date_of_birth: ?string,
     *     postcode: ?string,
     *     address_line_1: string,
     *     email: ?string,
     *     mobile_number: ?string
     * }  $needle
     */
    private function isEmptyNeedle(array $needle): bool
    {
        foreach ($needle as $value) {
            if ($value !== null && $value !== '') {
                return false;
            }
        }

        return true;
    }
}
