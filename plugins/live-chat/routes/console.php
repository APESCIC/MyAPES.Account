<?php

use Illuminate\Support\Facades\Route;
use Plugins\LiveChat\Http\Controllers\Staff\StaffLiveChatConsoleController;
use Plugins\LiveChat\Models\LiveChatConversation;

Route::bind('conversation', function (string $value): LiveChatConversation {
    return LiveChatConversation::query()->whereKey($value)->firstOrFail();
});

Route::get('/console.js', [StaffLiveChatConsoleController::class, 'script'])
    ->name('console-script');
Route::get('/', [StaffLiveChatConsoleController::class, 'index'])->name('index');
Route::post('/presence', [StaffLiveChatConsoleController::class, 'presence'])->name('presence');
Route::get('/{conversation}', [StaffLiveChatConsoleController::class, 'show'])->name('show');
Route::post('/{conversation}/replies', [StaffLiveChatConsoleController::class, 'reply'])->name('replies');
Route::post('/{conversation}/insert-article', [StaffLiveChatConsoleController::class, 'insertArticle'])->name('insert-article');
Route::post('/{conversation}/ticket', [StaffLiveChatConsoleController::class, 'turnIntoTicket'])->name('ticket');
Route::post('/{conversation}/transcript', [StaffLiveChatConsoleController::class, 'emailTranscript'])->name('transcript');
Route::post('/{conversation}/notes', [StaffLiveChatConsoleController::class, 'note'])->name('notes');
Route::post('/{conversation}/assign', [StaffLiveChatConsoleController::class, 'assign'])->name('assign');
Route::post('/{conversation}/close', [StaffLiveChatConsoleController::class, 'close'])->name('close');
