<?php

use App\Core\Embed\Middleware\ApplyEmbedFrameAncestors;
use App\Core\Embed\Middleware\ApplyEmbedTokenCors;
use Illuminate\Support\Facades\Route;
use Plugins\Tickets\Http\Controllers\EmbedTicketController;

/*
| Guest embed path. /embed/tickets/* stays the v0.69.0 alias.
| /embed/forms/* is the shared embed engine route for the same ticket form.
| Names: tickets.embed.* and embed.forms.*
*/

Route::get('/embed/tickets/loader.js', [EmbedTicketController::class, 'loader'])
    ->name('tickets.embed.loader');

Route::get('/embed/forms/loader.js', [EmbedTicketController::class, 'loader'])
    ->name('embed.forms.loader');

Route::get('/embed/forms/{publicKey}/preview', [EmbedTicketController::class, 'preview'])
    ->where('publicKey', 'tef_[A-Za-z0-9]+')
    ->name('embed.forms.preview');

Route::post('/embed/forms/{publicKey}/preview', [EmbedTicketController::class, 'previewStore'])
    ->where('publicKey', 'tef_[A-Za-z0-9]+')
    ->middleware('throttle:20,1')
    ->name('embed.forms.preview.store');

Route::get('/embed/tickets/verify/{token}', [EmbedTicketController::class, 'verify'])
    ->where('token', '[A-Za-z0-9]+')
    ->middleware('throttle:30,1')
    ->name('tickets.embed.verify');

Route::middleware([ApplyEmbedFrameAncestors::class])->group(function (): void {
    Route::match(['GET', 'OPTIONS'], '/embed/tickets/{publicKey}/token', [EmbedTicketController::class, 'mintToken'])
        ->where('publicKey', 'tef_[A-Za-z0-9]+')
        ->middleware(['throttle:60,1', ApplyEmbedTokenCors::class])
        ->name('tickets.embed.token');

    Route::get('/embed/tickets/{publicKey}', [EmbedTicketController::class, 'show'])
        ->where('publicKey', 'tef_[A-Za-z0-9]+')
        ->name('tickets.embed.show');

    Route::post('/embed/tickets/{publicKey}', [EmbedTicketController::class, 'store'])
        ->where('publicKey', 'tef_[A-Za-z0-9]+')
        ->middleware('throttle:20,1')
        ->name('tickets.embed.store');

    Route::match(['GET', 'OPTIONS'], '/embed/forms/{publicKey}/token', [EmbedTicketController::class, 'mintToken'])
        ->where('publicKey', 'tef_[A-Za-z0-9]+')
        ->middleware(['throttle:60,1', ApplyEmbedTokenCors::class])
        ->name('embed.forms.token');

    Route::get('/embed/forms/{publicKey}', [EmbedTicketController::class, 'show'])
        ->where('publicKey', 'tef_[A-Za-z0-9]+')
        ->name('embed.forms.show');

    Route::post('/embed/forms/{publicKey}', [EmbedTicketController::class, 'store'])
        ->where('publicKey', 'tef_[A-Za-z0-9]+')
        ->middleware('throttle:20,1')
        ->name('embed.forms.store');
});
