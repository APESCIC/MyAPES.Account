<?php

use Illuminate\Support\Facades\Route;
use Plugins\KnowledgeBase\Http\Controllers\Admin\AdminArticleController;
use Plugins\KnowledgeBase\Http\Controllers\Admin\AdminCategoryController;

/*
| Admin → Knowledge base (#1160–#1161).
| Mounted inside the admin group of routes/web.php behind the manage permission.
*/

Route::prefix('knowledge-base')->name('knowledge-base.')->group(function (): void {
    Route::get('/', [AdminArticleController::class, 'index'])->name('index');

    Route::get('/articles/create', [AdminArticleController::class, 'create'])->name('articles.create');
    Route::post('/articles', [AdminArticleController::class, 'store'])->name('articles.store');
    Route::get('/articles/{article}/edit', [AdminArticleController::class, 'edit'])->name('articles.edit');
    Route::put('/articles/{article}', [AdminArticleController::class, 'update'])->name('articles.update');
    Route::post('/articles/{article}/publish', [AdminArticleController::class, 'publish'])->name('articles.publish');
    Route::post('/articles/{article}/archive', [AdminArticleController::class, 'archive'])->name('articles.archive');
    Route::post('/articles/{article}/restore', [AdminArticleController::class, 'restore'])->name('articles.restore');
    Route::post('/articles/{article}/move', [AdminArticleController::class, 'move'])->name('articles.move');

    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');
    Route::post('/categories/{category}/move', [AdminCategoryController::class, 'move'])->name('categories.move');
});