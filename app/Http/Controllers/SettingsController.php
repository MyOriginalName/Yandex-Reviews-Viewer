<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrganizationRequest;
use App\Models\Organization;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Контроллер управления организациями пользователя:
// показать список, добавить новую, удалить.
class SettingsController extends Controller
{
    // GET /api/settings — список всех организаций текущего пользователя
    public function index(Request $request): JsonResponse
    {
        $organizations = Organization::where('user_id', $request->user()->id)
            ->withCount('reviews')           // Добавляет поле reviews_count в результат
            ->orderBy('created_at', 'desc')  // Сначала новые
            ->get();

        return response()->json($organizations);
    }

    // POST /api/settings — добавить новую организацию по ссылке Яндекс.Карт
    public function store(StoreOrganizationRequest $request): JsonResponse
    {
        $organization = Organization::create([
            'user_id' => $request->user()->id,
            'yandex_url' => $request->yandex_url,
        ]);

        $organization->loadCount('reviews');

        return response()->json($organization, 201);
    }

    // DELETE /api/settings/{id} — удалить организацию вместе со всеми отзывами
    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $organization = Organization::where('user_id', $request->user()->id)
                ->findOrFail($id);
        } catch (ModelNotFoundException) {
            return response()->json(['message' => 'Организация не найдена'], 404);
        }

        // Сначала удаляем связанные отзывы, потом саму организацию
        $organization->reviews()->delete();
        $organization->delete();

        return response()->json(['message' => 'Организация удалена']);
    }
}
