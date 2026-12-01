<?php

namespace App\Core\Embed\Support;

use App\Core\Embed\OriginNormaliser;
use Illuminate\Http\Request;

/**
 * Parent page origin for an embed request: Origin, parent_origin, then Referer.
 */
final class EmbedParentOrigin
{
    public static function fromRequest(Request $request): ?string
    {
        $header = self::normalise($request->headers->get('Origin'));
        $claimed = self::normalise($request->input('parent_origin') ?: $request->query('parent_origin'));

        // The token fetch is cross-site, so the Origin header is the parent website.
        // A form post from the iframe is same-origin to this app, so the signed
        // parent_origin field is the host website (#1009, #1010).
        if ($header !== null && ! self::isApplicationOrigin($header)) {
            return $header;
        }

        if ($claimed !== null) {
            return $claimed;
        }

        if ($header !== null) {
            return $header;
        }

        $referer = $request->headers->get('Referer');
        if (! is_string($referer) || $referer === '') {
            return null;
        }

        $parts = parse_url($referer);
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $normalised = OriginNormaliser::normalise($parts['scheme'].'://'.$parts['host'].$port);

        return $normalised === '' ? null : $normalised;
    }

    private static function normalise(mixed $origin): ?string
    {
        if (! is_string($origin) || $origin === '') {
            return null;
        }

        $normalised = OriginNormaliser::normalise($origin);

        return $normalised === '' ? null : $normalised;
    }

    private static function isApplicationOrigin(string $origin): bool
    {
        $app = OriginNormaliser::normalise((string) config('app.url'));

        return $app !== '' && $origin === $app;
    }
}
