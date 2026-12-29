<?php

use Illuminate\Support\Facades\Route;
use Plugins\KnowledgeBase\Http\Controllers\Staff\StaffArticleController;

/*
| Staff knowledge base tools (#1163–#1164).
*/

Route::get('/articles/search', [StaffArticleController::class, 'search'])
    ->middleware('throttle:60,1')
    ->name('articles.search');

Route::post('/articles/suggest', [StaffArticleController::class, 'suggest'])
    ->middleware('throttle:30,1')
    ->name('articles.suggest');