<?php

namespace App\Core\Embed;

use App\Core\Embed\Contracts\EmbeddableForm;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Short-lived signed embed session token. Binds a form to a parent origin.
 *
 * Payload shape v=1 matches the v0.69.0 ticket embed token so tokens already
 * issued stay valid until they expire.
 */
final class EmbedSessionToken
{
    public const TTL_SECONDS = 3600;

    public static function mint(EmbeddableForm $form, string $origin): string
    {
        $origin = OriginNormaliser::normalise($origin);

        return Crypt::encryptString(json_encode([
            'form_id' => $form->getEmbedFormId(),
            'public_key' => $form->getPublicKey(),
            'origin' => $origin,
            'exp' => now()->getTimestamp() + self::TTL_SECONDS,
            'v' => 1,
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * @return array{form_id: int, public_key: string, origin: string, exp: int}|null
     */
    public static function parse(?string $token): ?array
    {
        if ($token === null || $token === '') {
            return null;
        }

        try {
            $payload = json_decode(Crypt::decryptString($token), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }

        if (! is_array($payload)
            || ! isset($payload['form_id'], $payload['public_key'], $payload['origin'], $payload['exp'])
            || (int) ($payload['v'] ?? 0) !== 1) {
            return null;
        }

        return [
            'form_id' => (int) $payload['form_id'],
            'public_key' => (string) $payload['public_key'],
            'origin' => OriginNormaliser::normalise((string) $payload['origin']),
            'exp' => (int) $payload['exp'],
        ];
    }

    public static function validFor(EmbeddableForm $form, ?string $token, ?string $origin): bool
    {
        $payload = self::parse($token);
        if ($payload === null) {
            return false;
        }

        if ($payload['form_id'] !== $form->getEmbedFormId() || $payload['public_key'] !== $form->getPublicKey()) {
            return false;
        }

        if ($payload['exp'] < now()->getTimestamp()) {
            return false;
        }

        $origin = OriginNormaliser::normalise((string) $origin);

        return $origin !== ''
            && $payload['origin'] === $origin
            && $form->allowsOrigin($origin);
    }
}
