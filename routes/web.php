<?php

// Web-маршруты: все URL, кроме /api, отдают SPA-шаблон.
// Маршрутизацией на клиенте занимается Vue Router.

use Illuminate\Support\Facades\Route;

// Сatch-all: любой путь (кроме /api) отдаёт welcome.blade.php с Vue-приложением
Route::get('/{any}', function () {
    return view('welcome');
})->where('any', '.*');
