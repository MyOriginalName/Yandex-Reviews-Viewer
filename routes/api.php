<?php

// API-маршруты приложения.
// Все эндпоинты, кроме /login, защищены middleware auth:sanctum.

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

// Публичный маршрут: вход в систему
Route::post('/login', [AuthController::class, 'login']);

// Защищённые маршруты — требуют аутентификации через Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']); // Выход
    Route::get('/me', [AuthController::class, 'me']);          // Текущий пользователь

    // Управление организациями пользователя
    Route::get('/settings', [SettingsController::class, 'index']);   // Список
    Route::post('/settings', [SettingsController::class, 'store']);  // Добавить
    Route::delete('/settings/{id}', [SettingsController::class, 'destroy']); // Удалить

    // Парсинг и просмотр отзывов
    Route::post('/organizations/parse', [OrganizationController::class, 'parse']); // Запустить парсинг
    Route::get('/organizations/{id}/stats', [OrganizationController::class, 'stats']); // Статистика
    Route::get('/organizations/{id}/reviews', [OrganizationController::class, 'reviews']); // Отзывы (пагинированные)
});
