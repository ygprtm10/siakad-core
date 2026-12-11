<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RegionLevel;
use App\Http\Controllers\Controller;
use App\Services\Reference\RegionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Exposes cached hierarchical Neo Feeder region lookups for cascading dropdowns.
 */
class RegionController extends Controller
{
    /**
     * Handle GET /api/v1/regions requests.
     */
    public function index(Request $request, RegionService $regionService): JsonResponse
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer', 'min:1'],
            'level' => ['nullable', 'string', Rule::in(array_column(RegionLevel::cases(), 'value'))],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $parentId = isset($validated['parent_id']) ? (int) $validated['parent_id'] : null;
        $level = $validated['level'] ?? null;
        $search = $validated['search'] ?? null;

        $regions = $regionService->listByParent($parentId, $level, $search);

        return response()->json([
            'data' => $regions->values()->all(),
        ]);
    }
}
