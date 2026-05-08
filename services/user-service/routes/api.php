<?php

declare(strict_types=1);

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->group(static function (): void {
    Route::post('/auth/register', [UserController::class, 'register']);
    Route::post('/auth/login', [UserController::class, 'login']);

    Route::middleware('auth:sanctum')->group(static function (): void {
        Route::get('/users/{id}', [UserController::class, 'show']);
    });
});
