<?php

namespace App\Services;

use App\Core\Accounts\ProfileMatchAttempt;
use App\Core\Accounts\User;

/**
 * Rate limits and audit log for registration profile-match (#957).
 */
final class ProfileMatchAttemptService
{
    public const MAX_ATTEMPTS_PER_HOUR = 5;

    public function hashIp(?string $ip): string
    {
        return hash('sha256', ($ip ?? '').'|'.config('app.key'));
    }

    public function isRateLimited(User $account, ?string $ip): bool
    {
        $since = now()->subHour();
        $countable = [
            ProfileMatchAttempt::OUTCOME_EXACT,
            ProfileMatchAttempt::OUTCOME_PARTIAL,
            ProfileMatchAttempt::OUTCOME_NONE,
            ProfileMatchAttempt::OUTCOME_RATE_LIMITED,
        ];

        $accountCount = ProfileMatchAttempt::query()
            ->where('account_user_id', $account->id)
            ->where('created_at', '>=', $since)
            ->whereIn('outcome', $countable)
            ->count();

        if ($accountCount >= self::MAX_ATTEMPTS_PER_HOUR) {
            return true;
        }

        $ipHash = $this->hashIp($ip);

        $ipCount = ProfileMatchAttempt::query()
            ->where('ip_hash', $ipHash)
            ->where('created_at', '>=', $since)
            ->whereIn('outcome', $countable)
            ->count();

        return $ipCount >= self::MAX_ATTEMPTS_PER_HOUR;
    }

    public function record(User $account, ?string $ip, string $outcome): ProfileMatchAttempt
    {
        return ProfileMatchAttempt::query()->create([
            'account_user_id' => $account->id,
            'ip_hash' => $this->hashIp($ip),
            'outcome' => $outcome,
        ]);
    }
}