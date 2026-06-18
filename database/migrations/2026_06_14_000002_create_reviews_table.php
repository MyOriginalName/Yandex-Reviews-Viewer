<?php

// Миграция: создание таблицы reviews.
// Хранит отзывы, спарсенные с Яндекс.Карт.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete(); // К какой организации
            $table->string('author');                                                // Имя автора
            $table->unsignedTinyInteger('rating');                                   // Оценка 1-5
            $table->text('text');                                                    // Текст отзыва
            $table->dateTime('date');                                                // Дата публикации
            $table->string('yandex_review_id')->nullable();                          // ID в Яндексе (дедупликация)
            $table->timestamps();

            $table->index('organization_id'); // Индекс для быстрой выборки по организации
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
