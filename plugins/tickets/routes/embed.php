<?php

use App\Core\Embed\Middleware\ApplyEmbedFrameAncestors;
use App\Core\Embed\Middleware\ApplyEmbedTokenCors;
use App\Http\Controllers\Embed\EmbedFormDispatchController;
use Illuminate\Support\Facades\Route;
use Plugins\Tickets\Http\Controllers\EmbedTicketController;

/*
| Guest embed path. /embed/tickets/* stays the v0.69.0 ticket alias (tef_).
| /embed/forms/* is the shared engine for ticket (tef_) and volunteer (ref_) forms.
| One route per URI: EmbedFormDispatchController chooses the plugin controller.
| Names: tickets.embed.* and embed.forms.*
*/

$formKey = '(?:tef_|ref_|cf_)[A-Za-z0-9]+';

Route::get('/embed/tickets/loader.js', [EmbedTicketController::class, 'loader'])
    ->name('tickets.embed.loader');

Route::get('/embed/forms/loader.js', [EmbedTicketController::class, 'loader'])
    ->name('embed.forms.loader');

Route::get('/embed/forms/{publicKey}/preview', [EmbedFormDispatchController::class, 'preview'])
    ->where('publicKey', $formKey)
    ->name('embed.forms.preview');

Route::post('/embed/forms/{publicKey}/preview', [EmbedFormDispatchController::class, 'previewStore'])
    ->where('publicKey', $formKey)
    ->middleware('throttle:20,1')
    ->name('embed.forms.preview.store');

Route::get('/embed/tickets/verify/{token}', [EmbedTicketController::class, 'verify'])
    ->where('token', '[A-Za-z0-9]+')
    ->middleware('throttle:30,1')
    ->name('tickets.embed.verify');

Route::middleware([ApplyEmbedFrameAncestors::class])->group(function () use ($formKey): void {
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

    Route::match(['GET', 'OPTIONS'], '/embed/forms/{publicKey}/token', [EmbedFormDispatchController::class, 'mintToken'])
        ->where('publicKey', $formKey)
        ->middleware(['throttle:60,1', ApplyEmbedTokenCors::class])
        ->name('embed.forms.token');

    Route::get('/embed/forms/{publicKey}', [EmbedFormDispatchController::class, 'show'])
        ->where('publicKey', $formKey)
        ->name('embed.forms.show');

    Route::post('/embed/forms/{publicKey}', [EmbedFormDispatchController::class, 'store'])
        ->where('publicKey', $formKey)
        ->middleware('throttle:20,1')
        ->name('embed.forms.store');
});
