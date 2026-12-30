<?php

namespace Plugins\LiveChat\Http\Controllers\Admin;

use App\Core\Embed\AllowedOriginValidator;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Plugins\LiveChat\LiveChatAudit;
use Plugins\LiveChat\Models\LiveChatSavedReply;
use Plugins\LiveChat\Support\LiveChatSettings;

class AdminLiveChatSettingsController extends Controller
{
    public function edit(LiveChatSettings $settings): View
    {
        $current = $settings->current();

        return view('live_chat::admin.settings', [
            'settings' => $current,
            'originsText' => implode("\n", $current->allowed_origins ?? []),
            'snippet' => $this->snippet($current->public_key),
            'days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'],
            'savedReplies' => LiveChatSavedReply::query()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, LiveChatSettings $settings, AllowedOriginValidator $origins, LiveChatAudit $audit): RedirectResponse
    {
        $validated = $request->validate([
            'widget_enabled' => ['sometimes', 'boolean'],
            'welcome_message' => ['required', 'string', 'max:500'],
            'offline_message' => ['required', 'string', 'max:500'],
            'ask_name' => ['sometimes', 'boolean'],
            'ask_email' => ['sometimes', 'boolean'],
            'allowed_origins' => ['nullable', 'string'],
            'retention_months' => ['required', 'integer', 'min:1', 'max:36'],
            'hours' => ['required', 'array'],
            'hours.*.open' => ['nullable', 'date_format:H:i'],
            'hours.*.close' => ['nullable', 'date_format:H:i'],
            'hours.*.closed' => ['sometimes', 'boolean'],
        ]);

        $allowed = [];
        $rawOrigins = trim((string) ($validated['allowed_origins'] ?? ''));
        if ($rawOrigins !== '') {
            $allowed = $origins->parse($rawOrigins);
        }

        $hours = [];
        foreach (['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'] as $day) {
            $row = $validated['hours'][$day] ?? [];
            $closed = (bool) ($row['closed'] ?? false);
            $hours[$day] = $closed || empty($row['open']) || empty($row['close'])
                ? null
                : ['open' => $row['open'], 'close' => $row['close']];
        }

        $current = $settings->current();
        $current->fill([
            'widget_enabled' => $request->boolean('widget_enabled'),
            'welcome_message' => $validated['welcome_message'],
            'offline_message' => $validated['offline_message'],
            'ask_name' => $request->boolean('ask_name'),
            'ask_email' => $request->boolean('ask_email'),
            'allowed_origins' => $allowed,
            'retention_months' => $validated['retention_months'],
            'opening_hours' => $hours,
        ])->save();

        $audit->settings('updated', $current, $request->user());

        return redirect()
            ->route('admin.live-chat.index')
            ->with('status', __('live_chat::ui.admin.saved'));
    }

    private function snippet(string $publicKey): string
    {
        $src = url('/embed/chat/loader.js');

        return '<script src="'.$src.'" data-myapes-chat="'.$publicKey.'" defer></script>';
    }
}
