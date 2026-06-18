<?php

// Artisan-команда для ручного запуска парсинга из консоли (CLI).
// Использует YandexMapsParser (через IoC-контейнер Laravel).
// Пример: php artisan parse:organization 1 --maxReviews=100

use App\Models\Organization;
use App\Models\Review;
use App\Services\YandexMapsParser;
use Illuminate\Support\Facades\Log;

Artisan::command('parse:organization {id} {maxReviews=650}', function (YandexMapsParser $parser) {
    $id = (int) $this->argument('id');
    $maxReviews = (int) $this->argument('maxReviews');

    $org = Organization::find($id);
    if (!$org) {
        $this->error('Организация не найдена');
        return 1;
    }

    $this->info("Парсинг #{$id}, макс. {$maxReviews} отзывов...");

    try {
        // YandexMapsParser автоматически подставится через DI
        $result = $parser->parse($org->yandex_url, $maxReviews);

        $org->update([
            'name' => $result['name'],
            'yandex_sid' => $result['yandex_sid'],
            'average_rating' => $result['average_rating'],
            'total_ratings' => $result['total_ratings'],
            'total_reviews' => $result['total_reviews'],
            'parsed_at' => now(),
            'parsing' => false,
        ]);

        // Удаляем старые отзывы, сохраняем новые
        $org->reviews()->delete();
        $saved = 0;
        foreach ($result['reviews'] as $r) {
            if (!empty($r['yandex_review_id'])) {
                Review::create([
                    'organization_id' => $org->id,
                    'author' => $r['author'],
                    'rating' => $r['rating'],
                    'text' => $r['text'],
                    'date' => $r['date'],
                    'yandex_review_id' => $r['yandex_review_id'],
                ]);
                $saved++;
            }
        }

        $this->info("Готово: {$saved} отзывов");
    } catch (\Throwable $e) {
        Log::error("Parse error #{$id}: " . $e->getMessage());
        $org->update(['parsing' => false]);
        $this->error('Ошибка: ' . $e->getMessage());
        return 1;
    }

    return 0;
})->purpose('Парсинг отзывов');
