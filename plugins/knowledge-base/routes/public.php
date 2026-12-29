<?php

use Illuminate\Support\Facades\Route;
use Plugins\KnowledgeBase\Http\Controllers\ArticleFeedbackController;
use Plugins\KnowledgeBase\Http\Controllers\HelpCentreController;

/*
| Public help centre (#1162).
| Mounted from routes/web.php behind plugin.enabled:apes-cic,knowledge-base (guest-ok).
*/

Route::prefix('help-centre')->name('help-centre.')->group(function (): void {
    Route::post('/suggest', [HelpCentreController::class, 'publicSuggest'])
        ->middleware('throttle:30,1')
        ->name('suggest');
    Route::get('/', [HelpCentreController::class, 'index'])->name('index');
    Route::get('/search', [HelpCentreController::class, 'search'])->name('search');
    Route::get('/categories/{slug}', [HelpCentreController::class, 'category'])->name('categories.show');
    Route::get('/articles/{slug}', [HelpCentreController::class, 'article'])->name('articles.show');
    Route::post('/articles/{slug}/feedback', [ArticleFeedbackController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('articles.feedback');
});