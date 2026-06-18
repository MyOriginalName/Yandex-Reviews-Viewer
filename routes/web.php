<?php

use Illuminate\Support\Facades\Route;

// Все маршруты, не начинающиеся с /api, отдают SPA.
// Vue Router берёт маршрутизацию на клиенте.
Route::get('/{any}', function () {
    return view('welcome');
})->where('any', '.*');
