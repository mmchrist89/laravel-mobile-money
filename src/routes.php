<?php

use Illuminate\Support\Facades\Route;
use MobileMoney\Http\Controllers\WebhookController;

Route::prefix('mobile-money/webhooks')
    ->name('mobile-money.webhooks.')
    ->group(function () {
        Route::post('mtn', [WebhookController::class, 'mtnCallback'])->name('mtn');
        Route::post('airtel', [WebhookController::class, 'airtelCallback'])->name('airtel');
    });
