<?php

use Illuminate\Support\Facades\Route;
use Plugin\Paypal\Controllers\PaypalController;

Route::prefix('api')->middleware(['api'])->name('api.')->group(function () {
    Route::post('paypal/capture', [PaypalController::class, 'capture']);
});
