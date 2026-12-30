<?php

use Illuminate\Support\Facades\Route;
use Plugins\LiveChat\Http\Controllers\Admin\AdminLiveChatSavedReplyController;
use Plugins\LiveChat\Http\Controllers\Admin\AdminLiveChatSettingsController;
use Plugins\LiveChat\Models\LiveChatSavedReply;

Route::bind('savedReply', function (string $value): LiveChatSavedReply {
    return LiveChatSavedReply::query()->whereKey($value)->firstOrFail();
});

Route::prefix('live-chat')->name('live-chat.')->group(function (): void {
    Route::get('/', [AdminLiveChatSettingsController::class, 'edit'])->name('index');
    Route::put('/', [AdminLiveChatSettingsController::class, 'update'])->name('update');
    Route::post('/saved-replies', [AdminLiveChatSavedReplyController::class, 'store'])->name('saved-replies.store');
    Route::delete('/saved-replies/{savedReply}', [AdminLiveChatSavedReplyController::class, 'destroy'])->name('saved-replies.destroy');
});
