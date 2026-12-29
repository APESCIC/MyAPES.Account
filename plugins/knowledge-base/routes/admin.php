<?php

use Illuminate\Support\Facades\Route;
use Plugins\KnowledgeBase\Http\Controllers\Admin\AdminArticleController;

/*
| Admin → Knowledge base (#1160).
| Mounted inside the admin group of routes/web.php behind the manage permission.
*/

Route::prefix('knowledge-base')->name('knowledge-base.')->group(function (): void {
    Route::get('/', [AdminArticleController::class, 'index'])->name('index');
});
