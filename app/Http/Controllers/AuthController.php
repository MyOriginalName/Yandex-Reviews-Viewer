<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

// Контроллер аутентификации: логин, логаут, получение текущего пользователя.
// Использует Sanctum: при логине создаётся токен, который фронтенд хранит в localStorage.
class AuthController extends Controller
{
    // Авторизация: проверяет email + пароль, возвращает user + Bearer-токен
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Неверный email или пароль.'],
            ]);
        }

        // Создаём Sanctum-токен для SPA (фронтенд сохранит его в localStorage)
        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ]);
    }

    // Выход: удаляем текущий токен
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Вы вышли из системы.']);
    }

    // Возвращает данные аутентифицированного пользователя
    public function me(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }
}
