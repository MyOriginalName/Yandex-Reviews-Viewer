<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OrganizationController extends Controller
{
    public function parse(Request $request): JsonResponse
    {
        $request->validate([
            'organization_id' => 'required|exists:organizations,id',
            'max_reviews' => 'nullable|integer|min:1|max:10000',
        ]);

        $org = Organization::findOrFail($request->organization_id);

        if ($org->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($org->parsing) {
            return response()->json(['message' => 'Парсинг уже запущен'], 429);
        }

        $maxReviews = $request->integer('max_reviews', 650);

        $org->update(['parsing' => true, 'parsed_at' => null]);

        $scriptPath = base_path('resources/js/scripts/parse_yandex.cjs');
        $resultFile = storage_path("app/parse-result-{$org->id}.json");

        if (file_exists($resultFile)) unlink($resultFile);

        $chromePaths = [
            'C:\Program Files\Google\Chrome\Application\chrome.exe',
            'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe',
            'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe',
        ];
        $chromePath = null;
        foreach ($chromePaths as $p) {
            if (file_exists($p)) { $chromePath = $p; break; }
        }

        $cmd = "\"node\" \"{$scriptPath}\" \"" . addslashes($org->yandex_url) . "\"";
        $cmd .= " --max-reviews={$maxReviews}";
        $cmd .= " --output=\"{$resultFile}\"";
        if ($chromePath) {
            $cmd .= " --executable-path=\"{$chromePath}\"";
        }

        Log::debug('Starting parse process', ['cmd' => $cmd]);

        // proc_open + bypass_shell = CreateProcess без наследования сокетов
        $process = proc_open($cmd, [], $pipes, null, null, ['bypass_shell' => true]);

        if (!is_resource($process)) {
            $org->update(['parsing' => false]);
            Log::error('Failed to start parse process');
            return response()->json(['message' => 'Не удалось запустить парсер'], 500);
        }

        proc_close($process);

        return response()->json([
            'message' => 'Парсинг запущен',
            'organization_id' => $org->id,
        ]);
    }

    public function stats(Request $request, int $id): JsonResponse
    {
        $org = Organization::findOrFail($id);

        if ($org->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($org->parsing) {
            // Авто-сброс если зависло >90 секунд (нет файла результата)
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

    public function reviews(Request $request, int $id): JsonResponse
    {
        $org = Organization::findOrFail($id);

        if ($org->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $perPage = min((int) $request->get('per_page', 50), 100);

        $reviews = Review::where('organization_id', $id)
            ->orderBy('date', 'desc')
            ->paginate($perPage);

        return response()->json($reviews);
    }

    private function importResult(Organization $org): void
    {
        $resultFile = storage_path("app/parse-result-{$org->id}.json");

        if (!file_exists($resultFile)) return;

        $raw = file_get_contents($resultFile);
        @unlink($resultFile);

        $result = json_decode($raw, true);
        if (!$result) {
            Log::error("JSON parse error for org #{$org->id}");
            $org->update(['parsing' => false]);
            return;
        }

        if (!empty($result['error'])) {
            Log::error("Parse error for org #{$org->id}: {$result['error']}");
            $org->update(['parsing' => false]);
            return;
        }

        $org->update([
            'name' => $result['name'] ?? $org->name,
            'yandex_sid' => $result['yandex_sid'] ?? $org->yandex_sid,
            'average_rating' => $result['average_rating'] ?? null,
            'total_ratings' => $result['total_ratings'] ?? null,
            'total_reviews' => $result['total_reviews'] ?? 0,
            'parsed_at' => now(),
            'parsing' => false,
        ]);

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
