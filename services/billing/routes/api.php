<?php

declare(strict_types=1);

use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(static function (): void {
    // Public webhook endpoint
    Route::post('/webhooks/payment', [PaymentController::class, 'webhook']);

    // Protected routes
    Route::middleware('auth:sanctum')->group(static function (): void {
        Route::get('/invoices', [InvoiceController::class, 'index']);
        Route::get('/invoices/{id}', [InvoiceController::class, 'show']);
        Route::post('/payments/{invoice_id}/pay', [PaymentController::class, 'pay']);
    });
});
