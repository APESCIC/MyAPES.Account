<?php

namespace Plugins\LiveChat\Support;

use Illuminate\Support\Str;
use Plugins\LiveChat\Models\LiveChatConversation;
use Plugins\LiveChat\Models\LiveChatMessage;

final class LiveChatConversationService
{
    /**
     * @return array{conversation: LiveChatConversation, token: string}
     */
    public function start(?string $name, ?string $email, string $body, ?string $origin, ?int $userId = null): array
    {
        $token = Str::lower(Str::random(40));

        $conversation = LiveChatConversation::query()->create([
            'public_id' => 'lc_'.Str::lower(Str::random(24)),
            'visitor_token_hash' => hash('sha256', $token),
            'status' => LiveChatConversation::STATUS_WAITING,
            'user_id' => $userId,
            'visitor_name' => $name,
            'visitor_email' => $email,
            'source_origin' => $origin,
            'last_message_at' => now(),
        ]);

        $this->append($conversation, 'visitor', $body, null, LiveChatMessage::VISIBILITY_PUBLIC);

        app(LiveChatWaitingNotifier::class)->notify($conversation);

        return ['conversation' => $conversation->fresh(), 'token' => $token];
    }

    public function conversationForVisitor(string $publicId, string $token): ?LiveChatConversation
    {
        $conversation = LiveChatConversation::query()->where('public_id', $publicId)->first();
        if ($conversation === null) {
            return null;
        }

        if (!hash_equals($conversation->visitor_token_hash, hash('sha256', $token))) {
            return null;
        }

        return $conversation;
    }

    public function append(
        LiveChatConversation $conversation,
        string $authorType,
        string $body,
        ?int $authorUserId,
        string $visibility,
    ): LiveChatMessage {
        $message = $conversation->messages()->create([
            'author_type' => $authorType,
            'author_user_id' => $authorUserId,
            'visibility' => $visibility,
            'body' => $body,
        ]);

        $conversation->forceFill(['last_message_at' => now()])->save();

        return $message;
    }

    /**
     * @return list<array{id: int, author_type: string, body: string, visibility: string, created_at: string|null}>
     */
    public function messagesAfter(LiveChatConversation $conversation, int $afterId, bool $includeInternal): array
    {
        $query = $conversation->messages()->where('id', '>', $afterId)->orderBy('id');
        if (! $includeInternal) {
            $query->where('visibility', LiveChatMessage::VISIBILITY_PUBLIC);
        }

        return $query->get()->map(static fn (LiveChatMessage $message): array => [
            'id' => $message->id,
            'author_type' => $message->author_type,
            'body' => $message->body,
            'visibility' => $message->visibility,
            'created_at' => optional($message->created_at)?->toIso8601String(),
        ])->all();
    }

    public function assign(LiveChatConversation $conversation, int $userId): void
    {
        $conversation->forceFill([
            'assigned_to' => $userId,
            'status' => $conversation->status === LiveChatConversation::STATUS_CLOSED
                ? LiveChatConversation::STATUS_CLOSED
                : LiveChatConversation::STATUS_OPEN,
        ])->save();
    }

    public function close(LiveChatConversation $conversation): void
    {
        $conversation->forceFill([
            'status' => LiveChatConversation::STATUS_CLOSED,
            'closed_at' => now(),
        ])->save();
    }
}
