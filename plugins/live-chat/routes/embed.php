<?php

use Illuminate\Support\Facades\Route;
use Plugins\LiveChat\Http\Controllers\Embed\EmbedChatController;
use Plugins\LiveChat\Http\Controllers\Embed\EmbedChatConversationController;
use Plugins\LiveChat\Http\Middleware\ApplyLiveChatFrameAncestors;

Route::get('/embed/chat/loader.js', [EmbedChatController::class, 'loader'])
    ->name('live-chat.embed.loader');
Route::get('/embed/chat/widget.js', [EmbedChatController::class, 'widgetScript'])
    ->name('live-chat.embed.widget');

Route::middleware([ApplyLiveChatFrameAncestors::class])->group(function (): void {
    Route::get('/embed/chat/config', [EmbedChatController::class, 'config'])
        ->name('live-chat.embed.config');
    Route::get('/embed/chat', [EmbedChatController::class, 'show'])
        ->name('live-chat.embed.show');
    Route::post('/embed/chat/conversations', [EmbedChatConversationController::class, 'start'])
        ->name('live-chat.embed.conversations.start');
    Route::get('/embed/chat/conversations/{publicId}/messages', [EmbedChatConversationController::class, 'messages'])
        ->name('live-chat.embed.conversations.messages');
    Route::post('/embed/chat/conversations/{publicId}/messages', [EmbedChatConversationController::class, 'store'])
        ->name('live-chat.embed.conversations.store');
});
