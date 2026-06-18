<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrganizationRequest;
use App\Models\Organization;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $organizations = Organization::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($organizations);
    }

    public function store(StoreOrganizationRequest $request): JsonResponse
    {
        $organization = Organization::create([
            'user_id' => $request->user()->id,
            'yandex_url' => $request->yandex_url,
        ]);

        return response()->json($organization, 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $organization = Organization::where('user_id', $request->user()->id)
                ->findOrFail($id);
        } catch (ModelNotFoundException) {
            return response()->json(['message' => 'Организация не найдена'], 404);
        }

        $organization->reviews()->delete();
        $organization->delete();

        return response()->json(['message' => 'Организация удалена']);
    }
}
