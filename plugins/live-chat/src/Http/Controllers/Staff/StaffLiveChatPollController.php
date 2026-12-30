<?php

namespace Plugins\LiveChat\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Plugins\LiveChat\Models\LiveChatConversation;
use Plugins\LiveChat\Models\LiveChatMessage;
use Plugins\LiveChat\Support\LiveChatConversationService;

class StaffLiveChatPollController extends Controller
{
    public function messages(
        Request $request,
        LiveChatConversation $conversation,
        LiveChatConversationService $conversations,
    ): JsonResponse {
        $afterId = max(0, (int) $request->query('after_id', 0));

        return response()->json([
            'messages' => $conversations->messagesAfter($conversation, $afterId, true),
        ]);
    }

    public function reply(
        Request $request,
        LiveChatConversation $conversation,
        LiveChatConversationService $conversations,
    ): JsonResponse {
        abort_if($conversation->status === LiveChatConversation::STATUS_CLOSED, 409);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
        ]);

        if ($conversation->status === LiveChatConversation::STATUS_WAITING) {
            $conversation->forceFill([
                'status' => LiveChatConversation::STATUS_OPEN,
                'assigned_to' => $request->user()?->id,
            ])->save();
        }

        $message = $conversations->append(
            $conversation,
            'agent',
            $validated['message'],
            $request->user()?->id,
            LiveChatMessage::VISIBILITY_PUBLIC,
        );

        return response()->json([
            'message' => [
                'id' => $message->id,
                'author_type' => $message->author_type,
                'body' => $message->body,
                'visibility' => $message->visibility,
            ],
        ], 201);
    }
}
