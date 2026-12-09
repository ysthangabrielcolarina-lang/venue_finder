<?php

use App\Http\Controllers\Api\VenueApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (all addresses start with /api)
|--------------------------------------------------------------------------
| A small read-only JSON API. It only shows information that any visitor can
| already see on the website. It cannot create, change or delete anything.
| throttle:60,1 allows 60 requests per minute from the same address.
*/

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/venues', [VenueApiController::class, 'index'])->name('api.venues.index');
    Route::get('/venues/{venue}', [VenueApiController::class, 'show'])->name('api.venues.show');
    Route::get('/venues/{venue}/availability', [VenueApiController::class, 'availability'])->name('api.venues.availability');
});