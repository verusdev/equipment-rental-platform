<?php

declare(strict_types=1);

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\EquipmentController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(static function (): void {
    // Public routes
    Route::get('/equipment', [EquipmentController::class, 'index']);
    Route::get('/equipment/{slug}', [EquipmentController::class, 'show']);
    Route::get('/equipment/{id}/busy-slots', [EquipmentController::class, 'busySlots']);
    Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);

    // Protected routes
    Route::middleware('auth:sanctum')->group(static function (): void {
        Route::post('/equipment', [EquipmentController::class, 'store']);
        Route::put('/equipment/{id}', [EquipmentController::class, 'update']);
        Route::delete('/equipment/{id}', [EquipmentController::class, 'destroy']);
        Route::apiResource('categories', CategoryController::class)->only(['store', 'update', 'destroy']);
    });
});
