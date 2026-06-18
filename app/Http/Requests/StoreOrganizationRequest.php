<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// FormRequest для валидации ссылки на организацию в Яндекс.Картах.
// Проверяет, что URL имеет правильный формат (yandex.ru/maps/org/...).
class StoreOrganizationRequest extends FormRequest
{
    // Всегда разрешаем запрос (авторизация проверяется в контроллере)
    public function authorize(): bool
    {
        return true;
    }

    // Правила валидации
    public function rules(): array
    {
        return [
            'yandex_url' => [
                'required',
                'string',
                'max:2048',
                // Кастомная валидация: ссылка должна быть на карточку организации
                function (string $attribute, mixed $value, \Closure $fail) {
                    $pattern = '#^https?://(?:www\.)?yandex\.(?:ru|com|by|kz|ua)/maps/(?:org|biz)/#i';
                    if (!preg_match($pattern, $value)) {
                        $fail('Ссылка должна быть на карточку организации в Яндекс.Картах (yandex.ru/maps/org/...).');
                    }
                },
            ],
        ];
    }

    // Русские сообщения об ошибках
    public function messages(): array
    {
        return [
            'yandex_url.required' => 'Введите ссылку на Яндекс.Карты',
        ];
    }
}
