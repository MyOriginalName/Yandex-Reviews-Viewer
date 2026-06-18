<?php

// Точка входа Laravel: настройка приложения.
// Подключаем маршруты (web, api, console), включаем Sanctum stateful API
// и JSON-ответы для всех /api/* запросов.

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',           // SPA fallback
        api: __DIR__.'/../routes/api.php',            // REST API маршруты
        commands: __DIR__.'/../routes/console.php',   // Artisan-команды
        health: '/up',                                // Health check
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi(); // Режим SPA для Sanctum (через cookie)
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Все /api/* запросы возвращают JSON вместо HTML-страниц ошибок
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
