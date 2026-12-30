<?php

namespace Plugins\LiveChat\Support;

use Illuminate\Support\Facades\Log;

final class LiveChatLog
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function info(string $event, array $context = []): void
    {
        Log::info('live_chat.'.$event, $this->redact($context));
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function redact(array $context): array
    {
        $blocked = ['password', 'token', 'visitor_token', 'message', 'body', 'transcript'];
        $clean = [];

        foreach ($context as $key => $value) {
            $name = strtolower((string) $key);
            if (in_array($name, $blocked, true) || str_contains($name, 'token') || str_contains($name, 'password')) {
                continue;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }
}
