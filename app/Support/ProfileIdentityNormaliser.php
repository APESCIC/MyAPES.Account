<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Normalise identity fields for profile matching (#955).
 */
final class ProfileIdentityNormaliser
{
    public static function name(?string $value): string
    {
        $trimmed = mb_strtolower(trim((string) $value));
        $collapsed = (string) preg_replace('/\s+/u', ' ', $trimmed);

        return $collapsed;
    }

    public static function dateOfBirth(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof Carbon) {
            return $value->format('Y-m-d');
        }

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        $fromRules = ClientIdentityRules::normaliseDateOfBirth($trimmed);
        if ($fromRules !== null) {
            return $fromRules;
        }

        foreach (['Y-m-d', 'd-m-Y', 'd.m.Y'] as $format) {
            try {
                $parsed = Carbon::createFromFormat('!'.$format, $trimmed);
            } catch (\Throwable) {
                continue;
            }

            if ($parsed instanceof Carbon && $parsed->format($format) === $trimmed) {
                return $parsed->format('Y-m-d');
            }
        }

        return null;
    }

    public static function postcode(?string $value): ?string
    {
        $compact = strtoupper((string) preg_replace('/\s+/', '', trim((string) $value)));

        return $compact === '' ? null : $compact;
    }

    public static function addressLine(?string $value): string
    {
        $trimmed = mb_strtolower(trim((string) $value));
        $collapsed = (string) preg_replace('/\s+/u', ' ', $trimmed);
        $withoutPunctuation = (string) preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $collapsed);

        return trim((string) preg_replace('/\s+/u', ' ', $withoutPunctuation));
    }

    public static function email(?string $value): ?string
    {
        $email = mb_strtolower(trim((string) $value));

        return $email === '' ? null : $email;
    }

    public static function mobile(?string $value): ?string
    {
        $digits = (string) preg_replace('/\D+/', '', (string) $value);
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '44') && strlen($digits) >= 12) {
            return '+'.$digits;
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            return '+44'.substr($digits, 1);
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '7')) {
            return '+44'.$digits;
        }

        return str_starts_with($digits, '+') ? $digits : '+'.$digits;
    }
}
