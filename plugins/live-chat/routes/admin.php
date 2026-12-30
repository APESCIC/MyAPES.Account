<?php

use Illuminate\Support\Facades\Route;
use Plugins\LiveChat\Http\Controllers\Admin\AdminLiveChatSettingsController;

Route::prefix('live-chat')->name('live-chat.')->group(function (): void {
    Route::get('/', [AdminLiveChatSettingsController::class, 'edit'])->name('index');
    Route::put('/', [AdminLiveChatSettingsController::class, 'update'])->name('update');
});
