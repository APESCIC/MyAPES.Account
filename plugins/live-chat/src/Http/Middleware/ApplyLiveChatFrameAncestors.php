<?php

namespace Plugins\LiveChat\Http\Middleware;

use App\Core\Embed\Middleware\ApplyEmbedFrameAncestors;
use Closure;
use Illuminate\Http\Request;
use Plugins\LiveChat\Support\LiveChatSettings;
use Plugins\LiveChat\Support\LiveChatState;
use Symfony\Component\HttpFoundation\Response;

final class ApplyLiveChatFrameAncestors
{
    public function __construct(
        private readonly LiveChatState $state,
        private readonly LiveChatSettings $settings,
    ) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->state->enabled()) {
            abort(404);
        }

        $sources = $this->settings->frameAncestors();
        $request->attributes->set(
            ApplyEmbedFrameAncestors::REQUEST_KEY,
            $sources === [] ? ["'none'"] : $sources,
        );

        return $next($request);
    }
}
