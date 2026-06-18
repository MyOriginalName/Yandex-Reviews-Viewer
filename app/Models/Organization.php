<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Модель «Организация» — карточка компании на Яндекс.Картах.
// Содержит ссылку на организацию, её ID в Яндексе (yandex_sid),
// средний рейтинг, количество отзывов, флаг парсинга и дату последнего парсинга.
class Organization extends Model
{
    // Поля, доступные для массового заполнения (Mass Assignment)
    protected $fillable = [
        'user_id',         // ID владельца (связь с User)
        'name',            // Название организации (подтягивается с Яндекс.Карт)
        'yandex_url',      // Ссылка на карточку в Яндекс.Картах
        'yandex_sid',      // Внутренний ID организации в Яндексе
        'average_rating',  // Средний рейтинг (например, 4.35)
        'total_ratings',   // Сколько человек поставили оценку
        'total_reviews',   // Сколько текстовых отзывов
        'parsing',         // Флаг: идёт ли парсинг прямо сейчас
        'parsed_at',       // Когда последний раз успешно спарсили
    ];

    // Приведение типов: при чтении из БД значения преобразуются в нужный тип
    protected function casts(): array
    {
        return [
            'average_rating' => 'decimal:2',  // decimal с 2 знаками после запятой
            'total_ratings' => 'integer',
            'total_reviews' => 'integer',
            'parsing' => 'boolean',            // В БД 0/1, в PHP — true/false
            'parsed_at' => 'datetime',         // Автоматически становится Carbon-объектом
        ];
    }

    // Связь: организация принадлежит пользователю
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Связь: у организации много отзывов
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
