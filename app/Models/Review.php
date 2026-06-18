<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Модель «Отзыв» — один текстовый отзыв с Яндекс.Карт.
// Содержит автора, оценку (1-5), текст, дату и ID отзыва в Яндексе.
class Review extends Model
{
    protected $fillable = [
        'organization_id',  // К какой организации относится отзыв
        'author',           // Имя автора отзыва
        'rating',           // Оценка от 1 до 5
        'text',             // Текст отзыва
        'date',             // Дата публикации отзыва
        'yandex_review_id', // Уникальный ID отзыва в Яндексе (для дедупликации)
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',  // Целое число 1-5
            'date' => 'datetime',   // Автоматически в Carbon
        ];
    }

    // Связь: отзыв принадлежит организации
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
