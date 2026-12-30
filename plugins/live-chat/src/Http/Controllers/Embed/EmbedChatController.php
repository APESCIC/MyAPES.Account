<?php

namespace Plugins\LiveChat\Http\Controllers\Embed;

use App\Core\Embed\Support\EmbedParentOrigin;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Plugins\KnowledgeBase\Contracts\PublishedArticleLookup;
use Plugins\LiveChat\Support\LiveChatSettings;
use Plugins\LiveChat\Support\LiveChatState;
use Plugins\LiveChat\Support\LiveChatSubmitGuard;
use Plugins\LiveChat\Support\LiveChatVisitorIdentity;

class EmbedChatController extends Controller
{
    public function loader(): Response
    {
        return $this->script('embed-loader.js');
    }

    public function widgetScript(): Response
    {
        return $this->script('widget.js');
    }

    public function config(Request $request, LiveChatState $state, LiveChatSettings $settings): JsonResponse
    {
        if (! $state->enabled() || ! $settings->current()->widget_enabled) {
            return response()->json(['available' => false], 404);
        }

        $origin = $this->requestOrigin($request);
        if (! $settings->originAllowed($origin) && ! $this->sameAppOrigin($origin)) {
            return response()->json(['available' => false], 403);
        }

        $current = $settings->current();
        $open = $settings->isOpenNow();

        return response()->json([
            'available' => true,
            'open' => $open,
            'welcome_message' => $current->welcome_message,
            'offline_message' => $current->offline_message,
            'ask_name' => $current->ask_name,
            'ask_email' => $current->ask_email,
            'privacy_url' => url('/privacy'),
            'frame_url' => url('/embed/chat'),
            'launcher_label' => __('live_chat::ui.embed.launcher'),
            'frame_title' => __('live_chat::plugin.name'),
        ])->header('Access-Control-Allow-Origin', $origin ?? '')
            ->header('Vary', 'Origin');
    }

    public function show(
        Request $request,
        LiveChatState $state,
        LiveChatSettings $settings,
        PublishedArticleLookup $articles,
        LiveChatVisitorIdentity $identity,
    ): View {
        abort_unless($state->enabled() && $settings->current()->widget_enabled, 404);

        $origin = $this->requestOrigin($request);
        if ($origin !== null && ! $settings->originAllowed($origin) && ! $this->sameAppOrigin($origin)) {
            abort(403);
        }

        $current = $settings->current();
        $signedIn = $identity->signedInPublicUser($request);
        $submitGuard = app(LiveChatSubmitGuard::class);

        return view('live_chat::embed.widget', [
            'settings' => $current,
            'open' => $settings->isOpenNow(),
            'privacyUrl' => url('/privacy'),
            'suggestions' => $settings->isOpenNow() ? $articles->suggest(null, 3) : [],
            'signedIn' => $signedIn,
            'submitToken' => $settings->isOpenNow() ? $submitGuard->mintForRequest($request, $current) : '',
            'parentOrigin' => EmbedParentOrigin::fromRequest($request) ?? '',
        ]);
    }

    private function script(string $file): Response
    {
        $path = dirname(__DIR__, 4).'/resources/js/'.$file;
        abort_unless(is_file($path), 404);

        return response((string) file_get_contents($path), 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    private function requestOrigin(Request $request): ?string
    {
        $origin = $request->headers->get('Origin');
        if (is_string($origin) && $origin !== '') {
            return rtrim($origin, '/');
        }

        $referer = $request->headers->get('Referer');
        if (! is_string($referer) || $referer === '') {
            return rtrim((string) config('app.url'), '/') ?: null;
        }

        $parts = parse_url($referer);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $origin = $parts['scheme'].'://'.$parts['host'];
        if (! empty($parts['port'])) {
            $origin .= ':'.$parts['port'];
        }

        return $origin;
    }

    private function sameAppOrigin(?string $origin): bool
    {
        $app = rtrim((string) config('app.url'), '/');

        return $origin !== null && $app !== '' && $origin === $app;
    }
}
