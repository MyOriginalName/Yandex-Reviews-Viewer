<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Review;
use App\Services\YandexMapsParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

// Контроллер для парсинга, статистики и отзывов.
// Запускает Node.js-скрипт (Puppeteer) в фоне, результат читает из JSON-файла.
class OrganizationController extends Controller
{
    // POST /api/organizations/parse — запускает парсинг отзывов через Puppeteer
    public function parse(Request $request): JsonResponse
    {
        $request->validate([
            'organization_id' => 'required|exists:organizations,id',
            'max_reviews' => 'nullable|integer|min:1|max:10000',
        ]);

        $org = Organization::findOrFail($request->organization_id);

        // Проверяем, что организация принадлежит текущему пользователю
        if ($org->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        // Если парсинг уже запущен — возвращаем ошибку
        if ($org->parsing) {
            return response()->json(['message' => 'Парсинг уже запущен'], 429);
        }

        $maxReviews = $request->integer('max_reviews', 650); // По умолчанию 650 отзывов

        // Ставим флаг парсинга, чтобы не запустить повторно
        $org->update(['parsing' => true, 'parsed_at' => null]);

        // Временный файл, куда Node.js-скрипт запишет результат
        $resultFile = storage_path("app/parse-result-{$org->id}.json");
        if (file_exists($resultFile)) unlink($resultFile);

        // Формируем команду через сервис (единое место для всей логики)
        $cmd = YandexMapsParser::buildParseCommand($org->yandex_url, $maxReviews, $resultFile);

        Log::debug('Starting parse process', ['cmd' => $cmd]);

        // proc_open с bypass_shell запускает процесс напрямую (CreateProcess), без cmd.exe
        $process = proc_open($cmd, [], $pipes, null, null, ['bypass_shell' => true]);

        if (!is_resource($process)) {
            $org->update(['parsing' => false]);
            Log::error('Failed to start parse process');
            return response()->json(['message' => 'Не удалось запустить парсер'], 500);
        }

        proc_close($process); // Закрываем процесс — он работает в фоне

        return response()->json([
            'message' => 'Парсинг запущен',
            'organization_id' => $org->id,
        ]);
    }

    // GET /api/organizations/{id}/stats — статистика организации (рейтинг, кол-во отзывов, статус парсинга)
    public function stats(Request $request, int $id): JsonResponse
    {
        $org = Organization::findOrFail($id);

        if ($org->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($org->parsing) {
            // Если парсинг идёт дольше 90 секунд, а файла результата нет — сбрасываем
            $stuckSince = $org->updated_at?->diffInSeconds(now()) ?? 0;
            if ($stuckSince > 90) {
                $resultFile = storage_path("app/parse-result-{$org->id}.json");
                if (!file_exists($resultFile)) {
                    Log::warning("Parse stuck for org #{$org->id}, auto-reset");
                    $org->update(['parsing' => false]);
                    return response()->json([
                        'name' => $org->name,
                        'average_rating' => $org->average_rating,
                        'total_ratings' => $org->total_ratings,
                        'total_reviews' => $org->total_reviews,
                        'parsed_reviews' => $org->reviews()->count(),
                        'parsed_at' => $org->parsed_at,
                        'parsing' => false,
                        'error' => 'Парсинг превысил время ожидания',
                    ]);
                }
            }
            // Если файл результата появился — импортируем данные
            $this->importResult($org);
        }

        return response()->json([
            'name' => $org->name,
            'average_rating' => $org->average_rating,
            'total_ratings' => $org->total_ratings,
            'total_reviews' => $org->total_reviews,
            'parsed_reviews' => $org->reviews()->count(),
            'parsed_at' => $org->parsed_at,
            'parsing' => $org->parsing,
        ]);
    }

    // GET /api/organizations/{id}/reviews — пагинированный список отзывов
    public function reviews(Request $request, int $id): JsonResponse
    {
        $org = Organization::findOrFail($id);

        if ($org->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $perPage = min((int) $request->get('per_page', 50), 100); // Не больше 100 на страницу

        $reviews = Review::where('organization_id', $id)
            ->orderBy('date', 'desc') // Сначала новые
            ->paginate($perPage);

        return response()->json($reviews);
    }

    // Импорт результата парсинга из JSON-файла в БД
    private function importResult(Organization $org): void
    {
        $resultFile = storage_path("app/parse-result-{$org->id}.json");

        if (!file_exists($resultFile)) return;

        $raw = file_get_contents($resultFile);
        @unlink($resultFile); // Удаляем файл после прочтения

        $result = json_decode($raw, true);
        if (!$result) {
            Log::error("JSON parse error for org #{$org->id}");
            $org->update(['parsing' => false]);
            return;
        }

        // Если скрипт вернул ошибку
        if (!empty($result['error'])) {
            Log::error("Parse error for org #{$org->id}: {$result['error']}");
            $org->update(['parsing' => false]);
            return;
        }

        // Обновляем мета-данные организации
        $org->update([
            'name' => $result['name'] ?? $org->name,
            'yandex_sid' => $result['yandex_sid'] ?? $org->yandex_sid,
            'average_rating' => $result['average_rating'] ?? null,
            'total_ratings' => $result['total_ratings'] ?? null,
            'total_reviews' => $result['total_reviews'] ?? 0,
            'parsed_at' => now(),
            'parsing' => false,
        ]);

        // Удаляем старые отзывы и сохраняем новые
        $org->reviews()->delete();
        $saved = 0;
        foreach ($result['reviews'] ?? [] as $r) {
            if (!empty($r['yandex_review_id'])) {
                Review::create([
                    'organization_id' => $org->id,
                    'author' => $r['author'] ?? 'Аноним',
                    'rating' => (int) ($r['rating'] ?? 0),
                    'text' => $r['text'] ?? '',
                    'date' => $r['date'] ?? null,
                    'yandex_review_id' => $r['yandex_review_id'],
                ]);
                $saved++;
            }
        }

        Log::info("Imported {$saved} reviews for org #{$org->id}");
    }
}
