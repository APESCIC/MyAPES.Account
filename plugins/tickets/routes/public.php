<?php

use Illuminate\Support\Facades\Route;
use Plugins\Tickets\Http\Controllers\GuestOpenTicketConfirmController;
use Plugins\Tickets\Http\Controllers\PublicTicketEntryController;

/*
| Public "Open a ticket" flow (#965–#972).
| Live paths /open-a-ticket — names tickets.public.*
| Mounted from routes/web.php; guest store is open (throttled); confirm needs auth.
*/

Route::get('/open-a-ticket', [PublicTicketEntryController::class, 'index'])
    ->name('tickets.public.index');
Route::post('/open-a-ticket', [PublicTicketEntryController::class, 'store'])
    ->middleware(['throttle:20,1'])
    ->name('tickets.public.store');
Route::post('/open-a-ticket/draft', [PublicTicketEntryController::class, 'saveDraft'])
    ->middleware(['throttle:30,1'])
    ->name('tickets.public.draft');
Route::get('/open-a-ticket/check-email', [PublicTicketEntryController::class, 'checkEmail'])
    ->name('tickets.public.check-email');
Route::get('/open-a-ticket/confirm/{ticket}/{token}', GuestOpenTicketConfirmController::class)
    ->middleware(['auth', 'account.public'])
    ->where(['ticket' => '[0-9]+', 'token' => '[A-Za-z0-9]+'])
    ->name('tickets.public.confirm');
Route::get('/open-a-ticket/{service}/{area}/start', [PublicTicketEntryController::class, 'start'])
    ->where(['service' => '[a-z-]+', 'area' => '[a-z_]+'])
    ->middleware('account.public')
    ->name('tickets.public.start');
