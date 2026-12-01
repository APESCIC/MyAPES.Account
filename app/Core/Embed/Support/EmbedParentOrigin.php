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
        $origin = $request->headers->get('Origin')
            ?: $request->input('parent_origin')
            ?: $request->query('parent_origin');

        if (is_string($origin) && $origin !== '') {
            $normalised = OriginNormaliser::normalise($origin);

            return $normalised === '' ? null : $normalised;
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
}
