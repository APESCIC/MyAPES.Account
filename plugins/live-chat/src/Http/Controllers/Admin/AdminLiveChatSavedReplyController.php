<?php

namespace Plugins\LiveChat\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Plugins\LiveChat\Models\LiveChatSavedReply;

class AdminLiveChatSavedReplyController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:4000'],
        ]);

        LiveChatSavedReply::query()->create([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'sort_order' => (int) LiveChatSavedReply::query()->max('sort_order') + 1,
        ]);

        return redirect()
            ->route('admin.live-chat.index')
            ->with('status', __('live_chat::ui.admin.saved_reply_saved'));
    }

    public function destroy(LiveChatSavedReply $savedReply): RedirectResponse
    {
        $savedReply->delete();

        return redirect()
            ->route('admin.live-chat.index')
            ->with('status', __('live_chat::ui.admin.saved_reply_deleted'));
    }
}
