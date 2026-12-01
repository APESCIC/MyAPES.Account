<?php

namespace App\Core\Embed;

use App\Core\Embed\Contracts\EmbeddableForm;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * One-time submit token for an embedded form (#1010).
 *
 * Replaces the session CSRF cookie on embed routes. Bound to the form key
 * and the parent website, and refused when it is missing, expired or reused.
 */
final class EmbedSubmitToken
{
    public const FIELD = 'embed_submit_token';

    public static function ttl(): int
    {
        return max(60, (int) config('myapes.embed.submit_token_ttl', 1200));
    }

    public static function mint(EmbeddableForm $form, string $origin): string
    {
        $origin = OriginNormaliser::normalise($origin);
        $jti = (string) Str::uuid();

        Cache::put(self::cacheKey($jti), [
            'form_id' => $form->getEmbedFormId(),
            'public_key' => $form->getPublicKey(),
            'origin' => $origin,
        ], self::ttl());

        return encrypt(json_encode([
            'jti' => $jti,
            'form_id' => $form->getEmbedFormId(),
            'public_key' => $form->getPublicKey(),
            'origin' => $origin,
            'exp' => now()->getTimestamp() + self::ttl(),
            'v' => 1,
        ], JSON_THROW_ON_ERROR));
    }

    public static function consume(EmbeddableForm $form, ?string $token, ?string $origin): bool
    {
        $payload = self::parse($token);
        if ($payload === null) {
            return false;
        }

        if ($payload['form_id'] !== $form->getEmbedFormId() || $payload['public_key'] !== $form->getPublicKey()) {
            return false;
        }

        if ($payload['exp'] < now()->getTimestamp()) {
            Cache::forget(self::cacheKey($payload['jti']));

            return false;
        }

        $origin = OriginNormaliser::normalise((string) $origin);
        if ($origin === '' || $payload['origin'] !== $origin || ! $form->allowsOrigin($origin)) {
            return false;
        }

        $stored = Cache::pull(self::cacheKey($payload['jti']));
        if (! is_array($stored)) {
            return false;
        }

        return (int) ($stored['form_id'] ?? 0) === $form->getEmbedFormId()
            && (string) ($stored['public_key'] ?? '') === $form->getPublicKey()
            && (string) ($stored['origin'] ?? '') === $origin;
    }

    /**
     * @return array{jti: string, form_id: int, public_key: string, origin: string, exp: int}|null
     */
    private static function parse(?string $token): ?array
    {
        if ($token === null || $token === '') {
            return null;
        }

        try {
            $payload = json_decode(decrypt($token), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }

        if (! is_array($payload)
            || ! isset($payload['jti'], $payload['form_id'], $payload['public_key'], $payload['origin'], $payload['exp'])
            || (int) ($payload['v'] ?? 0) !== 1) {
            return null;
        }

        return [
            'jti' => (string) $payload['jti'],
            'form_id' => (int) $payload['form_id'],
            'public_key' => (string) $payload['public_key'],
            'origin' => OriginNormaliser::normalise((string) $payload['origin']),
            'exp' => (int) $payload['exp'],
        ];
    }

    private static function cacheKey(string $jti): string
    {
        return 'embed-submit-jti:'.$jti;
    }
}
