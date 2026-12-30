<?php

use Illuminate\Support\Facades\Route;
use Plugins\LiveChat\Http\Controllers\Staff\StaffLiveChatPollController;
use Plugins\LiveChat\Models\LiveChatConversation;

Route::bind('conversation', function (string $value): LiveChatConversation {
    return LiveChatConversation::query()->whereKey($value)->firstOrFail();
});

Route::get('/conversations/{conversation}/messages', [StaffLiveChatPollController::class, 'messages'])
    ->name('conversations.messages');
Route::post('/conversations/{conversation}/replies', [StaffLiveChatPollController::class, 'reply'])
    ->name('conversations.replies');
