<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Список / управление организациями пользователя
    Route::get('/settings', [SettingsController::class, 'index']);
    Route::post('/settings', [SettingsController::class, 'store']);
    Route::delete('/settings/{id}', [SettingsController::class, 'destroy']);

    // Парсинг, статистика, отзывы
    Route::post('/organizations/parse', [OrganizationController::class, 'parse']);
    Route::get('/organizations/{id}/stats', [OrganizationController::class, 'stats']);
    Route::get('/organizations/{id}/reviews', [OrganizationController::class, 'reviews']);
});
