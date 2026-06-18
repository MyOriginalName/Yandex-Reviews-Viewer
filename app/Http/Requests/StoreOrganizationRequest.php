<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'yandex_url' => [
                'required',
                'string',
                'max:2048',
                // Валидация, что ссылка похожа на карточку организации в Яндекс.Картах
                function (string $attribute, mixed $value, \Closure $fail) {
                    $pattern = '#^https?://(?:www\.)?yandex\.(?:ru|com|by|kz|ua)/maps/(?:org|biz)/#i';
                    if (!preg_match($pattern, $value)) {
                        $fail('Ссылка должна быть на карточку организации в Яндекс.Картах (yandex.ru/maps/org/...).');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'yandex_url.required' => 'Введите ссылку на Яндекс.Карты',
        ];
    }
}
