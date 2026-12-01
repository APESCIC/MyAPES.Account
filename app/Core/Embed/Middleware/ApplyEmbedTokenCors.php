<?php

namespace App\Core\Embed\Middleware;

use App\Core\Embed\Contracts\EmbedFormLocator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CORS for the embed token endpoint only (#1009).
 *
 * Reflects the request Origin when that website is on the form's allow-list.
 * No credentials header: the loader fetches with credentials omitted.
 */
final class ApplyEmbedTokenCors
{
    public function __construct(private readonly EmbedFormLocator $forms) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $allowedOrigin = $this->allowedOrigin($request);

        if ($request->isMethod('OPTIONS')) {
            $response = response('', $allowedOrigin === null ? 403 : 204);
        } else {
            $response = $next($request);
        }

        if ($allowedOrigin === null) {
            return $response;
        }

        $response->headers->set('Access-Control-Allow-Origin', $allowedOrigin);
        $response->headers->set('Vary', $this->appendVary($response->headers->get('Vary')));
        $response->headers->set('Access-Control-Allow-Methods', 'GET, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', 'Accept, Content-Type, Origin');
        $response->headers->set('Access-Control-Max-Age', '600');

        return $response;
    }

    private function allowedOrigin(Request $request): ?string
    {
        $origin = $request->headers->get('Origin');
        $publicKey = $request->route('publicKey');
        if (! is_string($origin) || $origin === '' || ! is_string($publicKey) || $publicKey === '') {
            return null;
        }

        $form = $this->forms->findByPublicKey($publicKey);
        if ($form === null || ! $form->allowsOrigin($origin)) {
            return null;
        }

        return $origin;
    }

    private function appendVary(?string $existing): string
    {
        $parts = array_values(array_filter(array_map(
            static fn (string $part): string => trim($part),
            explode(',', (string) $existing),
        )));

        if (! in_array('Origin', $parts, true)) {
            $parts[] = 'Origin';
        }

        return implode(', ', $parts);
    }
}
