<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['auth:sanctum'])->group(function (): void {
    Route::post('/payments', [App\Http\Controllers\PaymentController::class, 'store']);
    Route::get('/payments/{id}', [App\Http\Controllers\PaymentController::class, 'show']);
});

Route::prefix('v1')->group(function (): void {
    Route::post('/webhooks/payment/gateway', [App\Http\Controllers\PaymentController::class, 'webhook']);
});
