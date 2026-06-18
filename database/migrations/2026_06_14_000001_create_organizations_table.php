<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('yandex_url');
            $table->string('yandex_sid')->nullable()->comment('ID организации в Яндекс.Картах');
            $table->decimal('average_rating', 3, 2)->nullable()->comment('Средний рейтинг');
            $table->unsignedInteger('total_ratings')->nullable()->comment('Количество оценок (люди поставили оценку)');
            $table->unsignedInteger('total_reviews')->nullable()->comment('Количество текстовых отзывов');
            $table->timestamp('parsed_at')->nullable()->comment('Когда последний раз парсили');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
