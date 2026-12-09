<?php

use App\Http\Controllers\Api\InboundEmailController;
use App\Http\Controllers\Api\InboundWebFormController;
use Illuminate\Support\Facades\Route;

/*
 * Signed intake endpoints. Callers sign `timestamp.rawBody` with the shared
 * secret; see App\Http\Middleware\VerifyWebhookSignature.
 */
Route::middleware('webhook.signature')->group(function () {
    Route::post('/inbound/email', InboundEmailController::class)->name('api.inbound.email');
    Route::post('/inbound/webform', InboundWebFormController::class)->name('api.inbound.webform');
});
