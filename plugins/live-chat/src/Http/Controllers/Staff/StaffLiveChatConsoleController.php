<?php

namespace Plugins\LiveChat\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Plugins\KnowledgeBase\Contracts\PublishedArticleLookup;
use Plugins\LiveChat\Models\LiveChatAgentPresence;
use Plugins\LiveChat\Models\LiveChatConversation;
use Plugins\LiveChat\Models\LiveChatMessage;
use Plugins\LiveChat\Models\LiveChatSavedReply;
use Plugins\LiveChat\Support\LiveChatConversationService;

class StaffLiveChatConsoleController extends Controller
{
    public function index(Request $request): View
    {
        $queue = (string) $request->query('queue', 'waiting');
        if (!in_array($queue, ['waiting', 'mine', 'all'], true)) {
            $queue = 'waiting';
        }

        $userId = (int) $request->user()?->id;
        $conversations = LiveChatConversation::query()
            ->with('assignee')
            ->when($queue === 'waiting', fn ($query) => $query->where('status', LiveChatConversation::STATUS_WAITING))
            ->when($queue === 'mine', fn ($query) => $query->where('assigned_to', $userId)->where('status', '!=', LiveChatConversation::STATUS_CLOSED))
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->get();

        $presence = LiveChatAgentPresence::query()->firstOrCreate(
            ['user_id' => $userId],
            ['online' => false],
        );

        return view('live_chat::console.index', [
            'queue' => $queue,
            'conversations' => $conversations,
            'presence' => $presence,
        ]);
    }

    public function show(
        Request $request,
        LiveChatConversation $conversation,
        LiveChatConversationService $conversations,
        PublishedArticleLookup $articles,
    ): View {
        $presence = LiveChatAgentPresence::query()->firstOrCreate(
            ['user_id' => (int) $request->user()?->id],
            ['online' => false],
        );

        return view('live_chat::console.show', [
            'conversation' => $conversation->load(['assignee', 'messages']),
            'messages' => $conversations->messagesAfter($conversation, 0, true),
            'savedReplies' => LiveChatSavedReply::query()->orderBy('sort_order')->orderBy('id')->get(),
            'presence' => $presence,
            'articles' => $articles->suggest(null, 3),
        ]);
    }

    public function insertArticle(
        Request $request,
        LiveChatConversation $conversation,
        PublishedArticleLookup $articles,
    ): RedirectResponse {
        abort_if($conversation->status === LiveChatConversation::STATUS_CLOSED, 409);

        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:200'],
        ]);

        $article = $articles->findPublished($validated['slug']);
        abort_if($article === null, 404);

        return redirect()
            ->route('live-chat.show', $conversation)
            ->withInput(['message' => $article['insert_text']]);
    }

    public function reply(
        Request $request,
        LiveChatConversation $conversation,
        LiveChatConversationService $conversations,
    ): RedirectResponse {
        abort_if($conversation->status === LiveChatConversation::STATUS_CLOSED, 409);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
        ]);

        if ($conversation->status === LiveChatConversation::STATUS_WAITING) {
            $conversations->assign($conversation, (int) $request->user()?->id);
        }

        $conversations->append(
            $conversation,
            'agent',
            $validated['message'],
            $request->user()?->id,
            LiveChatMessage::VISIBILITY_PUBLIC,
        );

        return redirect()->route('live-chat.show', $conversation);
    }

    public function note(
        Request $request,
        LiveChatConversation $conversation,
        LiveChatConversationService $conversations,
    ): RedirectResponse {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $conversations->append(
            $conversation,
            'agent',
            $validated['message'],
            $request->user()?->id,
            LiveChatMessage::VISIBILITY_INTERNAL,
        );

        return redirect()->route('live-chat.show', $conversation);
    }

    public function assign(
        Request $request,
        LiveChatConversation $conversation,
        LiveChatConversationService $conversations,
    ): RedirectResponse {
        abort_if($conversation->status === LiveChatConversation::STATUS_CLOSED, 409);
        $conversations->assign($conversation, (int) $request->user()?->id);

        return redirect()->route('live-chat.show', $conversation);
    }

    public function close(
        LiveChatConversation $conversation,
        LiveChatConversationService $conversations,
    ): RedirectResponse {
        $conversations->close($conversation);

        return redirect()->route('live-chat.index', ['queue' => 'all']);
    }

    public function presence(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'online' => ['required', 'boolean'],
        ]);

        LiveChatAgentPresence::query()->updateOrCreate(
            ['user_id' => (int) $request->user()?->id],
            ['online' => (bool) $validated['online']],
        );

        return back();
    }

    public function script(): Response
    {
        $path = dirname(__DIR__, 4).'/resources/js/console.js';
        abort_unless(is_file($path), 404);

        return response((string) file_get_contents($path), 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'private, max-age=0',
        ]);
    }
}
