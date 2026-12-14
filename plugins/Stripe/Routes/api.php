<?php

use Illuminate\Support\Facades\Route;
use Plugin\Stripe\Controllers\StripeController;

Route::prefix('api')->middleware(['api'])->name('api.')->group(function () {
    Route::post('stripe/capture', [StripeController::class, 'capture']);
});
