<?php

// Миграция: создание таблицы organizations.
// Хранит карточки организаций с Яндекс.Карт.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // Владелец
            $table->string('name')->nullable();                             // Название (спарсенное)
            $table->string('yandex_url');                                   // Ссылка на Яндекс.Карты
            $table->string('yandex_sid')->nullable();                       // ID организации в Яндексе
            $table->decimal('average_rating', 3, 2)->nullable();           // Средний рейтинг (4.35)
            $table->unsignedInteger('total_ratings')->nullable();           // Сколько оценок поставили
            $table->unsignedInteger('total_reviews')->nullable();           // Сколько текстовых отзывов
            $table->boolean('parsing')->default(false);                     // Флаг: идёт парсинг?
            $table->timestamp('parsed_at')->nullable();                     // Когда парсили последний раз
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
