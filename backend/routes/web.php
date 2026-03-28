<?php

use App\Http\Controllers\WebhookController;
use App\Http\Middleware\VerifyWebhookSignature;
use Illuminate\Support\Facades\Route;

// WhatsApp Webhook
Route::middleware(VerifyWebhookSignature::class)->group(function () {
    Route::get('/webhook', [WebhookController::class, 'verify']);
    Route::post('/webhook', [WebhookController::class, 'receive']);
});

// Health check
Route::get('/health', fn () => response()->json(['status' => 'ok', 'timestamp' => now()]));
