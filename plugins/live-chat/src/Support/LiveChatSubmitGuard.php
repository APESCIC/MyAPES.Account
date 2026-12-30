<?php

namespace Plugins\LiveChat\Support;

use App\Core\Embed\EmbedSubmitToken;
use App\Core\Embed\Support\EmbedParentOrigin;
use Illuminate\Http\Request;
use Plugins\LiveChat\Models\LiveChatSetting;

final class LiveChatSubmitGuard
{
    public function assertStartAllowed(Request $request, LiveChatSettings $settings): void
    {
        $form = $settings->current();
        $origin = EmbedParentOrigin::fromRequest($request) ?? '';
        $submitToken = $request->input(EmbedSubmitToken::FIELD);

        if (! EmbedSubmitToken::consume($form, is_string($submitToken) ? $submitToken : null, $origin)) {
            abort(422, __('live_chat::ui.embed.submit_token'));
        }
    }

    public function mintForRequest(Request $request, LiveChatSetting $settings): string
    {
        $origin = EmbedParentOrigin::fromRequest($request) ?? '';

        if ($origin === '' || ! $settings->allowsOrigin($origin)) {
            return '';
        }

        return EmbedSubmitToken::mint($settings, $origin);
    }
}