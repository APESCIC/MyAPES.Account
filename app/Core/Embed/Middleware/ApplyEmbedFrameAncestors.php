<?php

namespace App\Core\Embed\Middleware;

use App\Core\Embed\Contracts\EmbedFormLocator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mark embed responses so SecurityHeaders uses the form's frame-ancestors list.
 */
final class ApplyEmbedFrameAncestors
{
    public const REQUEST_KEY = 'embed.frame_ancestors';

    public function __construct(private readonly EmbedFormLocator $forms) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $publicKey = $request->route('publicKey');
        if (is_string($publicKey) && $publicKey !== '') {
            $form = $this->forms->findByPublicKey($publicKey);
            if ($form !== null) {
                $sources = $form->frameAncestorsSources();
                $request->attributes->set(self::REQUEST_KEY, $sources === [] ? ["'none'"] : $sources);
            }
        }

        return $next($request);
    }
}
