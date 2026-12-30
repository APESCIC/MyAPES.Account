<?php

namespace Plugins\LiveChat\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

final class LiveChatSpamGuard
{
    public const MAX_PER_MINUTE = 8;

    public function assertAllowed(Request $request, ?string $visitorKey = null): void
    {
        abort_if($this->honeypotFilled($request), 422);

        $ipKey = 'live-chat:ip:'.(string) $request->ip();
        abort_if(RateLimiter::tooManyAttempts($ipKey, self::MAX_PER_MINUTE), 429);
        RateLimiter::hit($ipKey, 60);

        if ($visitorKey !== null && $visitorKey !== '') {
            $visitorRateKey = 'live-chat:visitor:'.hash('sha256', $visitorKey);
            abort_if(RateLimiter::tooManyAttempts($visitorRateKey, self::MAX_PER_MINUTE), 429);
            RateLimiter::hit($visitorRateKey, 60);
        }
    }

    public function honeypotFilled(Request $request): bool
    {
        return trim((string) $request->input('company', '')) !== '';
    }
}
