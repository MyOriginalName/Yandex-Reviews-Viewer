<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Yandex Reviews') }}</title>
    {{-- Подключаем Vue.js SPA через Vite --}}
    @vite(['resources/js/main.js'])
</head>
<body>
    {{-- Vue приложение монтируется в этот div --}}
    <div id="app"></div>
</body>
</html>
