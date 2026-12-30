<?php

namespace Plugins\LiveChat\Http\Controllers\Embed;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Plugins\LiveChat\Models\LiveChatConversation;
use Plugins\LiveChat\Models\LiveChatMessage;
use App\Core\Embed\Support\EmbedParentOrigin;
use Plugins\LiveChat\Support\LiveChatConversationService;
use Plugins\LiveChat\Support\LiveChatLog;
use Plugins\LiveChat\Support\LiveChatSettings;
use Plugins\LiveChat\Support\LiveChatSpamGuard;
use Plugins\LiveChat\Support\LiveChatState;
use Plugins\LiveChat\Support\LiveChatSubmitGuard;
use Plugins\LiveChat\Support\LiveChatVisitorIdentity;

class EmbedChatConversationController extends Controller
{
    public function start(
        Request $request,
        LiveChatState $state,
        LiveChatSettings $settings,
        LiveChatConversationService $conversations,
        LiveChatVisitorIdentity $identity,
        LiveChatSpamGuard $spam,
        LiveChatLog $log,
        LiveChatSubmitGuard $submitGuard,
    ): JsonResponse {
        abort_unless($state->enabled() && $settings->current()->widget_enabled, 404);
        abort_unless($settings->isOpenNow(), 409);
        $spam->assertAllowed($request);
        $submitGuard->assertStartAllowed($request, $settings);

        $current = $settings->current();
        $guest = $identity->signedInPublicUser($request) === null;

        $rules = [
            'message' => ['required', 'string', 'max:4000'],
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255'],
        ];
        if ($guest && $current->ask_name) {
            $rules['name'] = ['required', 'string', 'max:120'];
        }
        if ($guest && $current->ask_email) {
            $rules['email'] = ['required', 'email', 'max:255'];
        }

        $validated = $request->validate($rules);

        $visitor = $identity->resolve(
            $request,
            $settings,
            $validated['name'] ?? null,
            $validated['email'] ?? null,
        );

        $started = $conversations->start(
            $visitor['name'],
            $visitor['email'],
            $validated['message'],
            EmbedParentOrigin::fromRequest($request),
            $visitor['user_id'],
        );

        $log->info('conversation_started', [
            'conversation_id' => $started['conversation']->id,
            'origin' => $started['conversation']->source_origin,
            'signed_in' => $visitor['user_id'] !== null,
        ]);

        return response()->json([
            'public_id' => $started['conversation']->public_id,
            'token' => $started['token'],
            'messages' => $conversations->messagesAfter($started['conversation'], 0, false),
            'status' => $started['conversation']->status,
        ], 201);
    }

    public function messages(
        Request $request,
        string $publicId,
        LiveChatConversationService $conversations,
    ): JsonResponse {
        $conversation = $this->visitorConversation($request, $publicId, $conversations);
        $afterId = max(0, (int) $request->query('after_id', 0));

        return response()->json([
            'status' => $conversation->status,
            'messages' => $conversations->messagesAfter($conversation, $afterId, false),
        ]);
    }

    public function store(
        Request $request,
        string $publicId,
        LiveChatConversationService $conversations,
        LiveChatSpamGuard $spam,
        LiveChatLog $log,
    ): JsonResponse {
        $conversation = $this->visitorConversation($request, $publicId, $conversations);
        if ($conversation->status === LiveChatConversation::STATUS_CLOSED) {
            return response()->json([
                'message' => __('live_chat::ui.embed.closed'),
                'status' => LiveChatConversation::STATUS_CLOSED,
            ], 409);
        }
        $spam->assertAllowed($request, (string) $request->headers->get('X-Live-Chat-Token', ''));

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $message = $conversations->append(
            $conversation,
            'visitor',
            $validated['message'],
            null,
            LiveChatMessage::VISIBILITY_PUBLIC,
        );

        $log->info('visitor_message', [
            'conversation_id' => $conversation->id,
            'message_id' => $message->id,
        ]);

        return response()->json([
            'message' => [
                'id' => $message->id,
                'author_type' => $message->author_type,
                'body' => $message->body,
                'visibility' => $message->visibility,
            ],
        ], 201);
    }

    private function visitorConversation(
        Request $request,
        string $publicId,
        LiveChatConversationService $conversations,
    ): LiveChatConversation {
        $token = (string) $request->headers->get('X-Live-Chat-Token', '');
        $conversation = $conversations->conversationForVisitor($publicId, $token);
        abort_if($conversation === null, 404);

        return $conversation;
    }
}
