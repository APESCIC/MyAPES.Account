<?php

namespace App\Services;

use App\Core\Accounts\User;
use App\Core\Accounts\UserProfile;
use Illuminate\Support\Carbon;

/**
 * Side-by-side profile fields for staff link review (#959).
 */
final class ProfileLinkFieldComparison
{
    /** @var list<string> */
    private const PROFILE_KEYS = [
        'first_name',
        'last_name',
        'preferred_name',
        'date_of_birth',
        'email',
        'mobile_number',
        'phone',
        'address_line_1',
        'address_line_2',
        'town_city',
        'county',
        'postcode',
        'country',
    ];

    /**
     * @return list<array{key: string, label: string, account: ?string, profile: ?string, differs: bool}>
     */
    public function compare(User $account, User $profile): array
    {
        $account->loadMissing('profile');
        $profile->loadMissing('profile');

        $rows = [];

        foreach (self::PROFILE_KEYS as $key) {
            if ($key === 'email') {
                $left = $this->display($account->email);
                $right = $this->display($profile->email);
            } else {
                $left = $this->profileValue($account->profile, $key);
                $right = $this->profileValue($profile->profile, $key);
            }

            $rows[] = [
                'key' => $key,
                'label' => (string) __("profile_matching.fields.{$key}"),
                'account' => $left,
                'profile' => $right,
                'differs' => $this->normalise($left) !== $this->normalise($right),
            ];
        }

        return $rows;
    }

    private function profileValue(?UserProfile $profile, string $key): ?string
    {
        if ($profile === null) {
            return null;
        }

        $value = $profile->{$key};

        if ($value instanceof Carbon) {
            return $value->format('Y-m-d');
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return $this->display($value);
    }

    private function display(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $trimmed = trim($value);

            return $trimmed === '' ? null : $trimmed;
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return null;
    }

    private function normalise(?string $value): string
    {
        return $value === null ? '' : mb_strtolower($value);
    }
}