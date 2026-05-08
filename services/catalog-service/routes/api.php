<?php

declare(strict_types=1);

use App\Http\Controllers\EquipmentController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->group(static function (): void {
    Route::get('/catalog/categories', [\App\Http\Controllers\CategoryController::class, 'index']);

    Route::get('/equipment', [\App\Http\Controllers\EquipmentController::class, 'index']);
    Route::get('/equipment/{id}', [EquipmentController::class, 'show']);

    Route::middleware('auth:sanctum')->group(static function (): void {
        Route::post('/equipment', [EquipmentController::class, 'store']);
    });
});
