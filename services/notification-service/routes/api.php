<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => ['status' => 'ok']);

Route::prefix('v1')->middleware('auth:sanctum')->group(function (): void {
    Route::get('/notifications', [App\Http\Controllers\NotificationController::class, 'index']);
});
