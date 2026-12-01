<?php

namespace App\Core\Embed;

use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Short-lived proof that an embed response is an admin preview (#1008).
 *
 * The token does not store wording or theme. Those stay in the query string
 * so the preview can show unsaved changes. It never authorises a real submission.
 */
final class EmbedPreviewToken
{
    public const TTL_SECONDS = 900;

    public static function mint(string $publicKey): string
    {
        return Crypt::encryptString(json_encode([
            'preview' => true,
            'public_key' => $publicKey,
            'exp' => now()->getTimestamp() + self::TTL_SECONDS,
            'v' => 1,
        ], JSON_THROW_ON_ERROR));
    }

    public static function matches(string $publicKey, ?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        try {
            $payload = json_decode(Crypt::decryptString($token), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return false;
        }

        if (! is_array($payload) || ($payload['preview'] ?? false) !== true || (int) ($payload['v'] ?? 0) !== 1) {
            return false;
        }

        if (($payload['public_key'] ?? null) !== $publicKey) {
            return false;
        }

        return (int) ($payload['exp'] ?? 0) >= now()->getTimestamp();
    }
}
