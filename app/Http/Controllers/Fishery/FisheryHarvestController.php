<?php

namespace App\Http\Controllers\Fishery;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\SheetView;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Symfony\Component\HttpFoundation\Response;

class FisheryHarvestController extends Controller
{
    /**
     * Get harvests for a fishery pool cycle owned by the authenticated user.
     *
     * URL: { cycleId: int }
     */
    public function getHarvestsByCycle(Request $request, int $cycleId): JsonResponse
    {
        $cycle = $request->user()
            ->fisheryPoolCycles()
            ->whereKey($cycleId)
            ->first();

        if (! $cycle) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak ditemukan.',
            ], 404);
        }

        $harvests = $cycle->harvests()
        ->with('harvestItems')
        ->get();

        return response()->json([
            'success' => true,
            'data' => $harvests,
        ]);
    }

    public function createNewHarvest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_cycle_id' => ['required', 'integer'],
            'label' => ['required', 'string', 'max:100'],
        ]);

        $cycle = $request->user()
            ->fisheryPoolCycles()
            ->whereKey($validated['pool_cycle_id'])
            ->first();

        if (! $cycle) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak ditemukan.',
            ], 404);
        }

        $harvest = $cycle->harvests()->create([
            'label' => $validated['label'],
            'price' => 0,
            'scale' => 45,
        ]);

        $formattedResult = $harvest;
        $formattedResult['deleted_at'] = null;
        $formattedResult['harvest_items'] = [];

        return response()->json([
            'success' => true,
            'message' => 'Data panen berhasil ditambahkan.',
            'data' => ['harvest' => $formattedResult],
        ], 201);
    }

    /**
     * Create a new harvest for a fishery pool cycle owned by the authenticated user.
     *
     * URL: POST /v1/fishery/harvest/add
     *
     * Body: {
     *   "pool_cycle_id": int,
     *   "category": "besar"|"salai"|"langsir",
     *   "harvest_date": "Y-m-d",
     *   "name": string,
     *   "scale_count": int,
     *   "extra_kg": int
     * }
     */
    public function store(Request $request): JsonResponse   /// harvest items, already migrated // delete
    {
        $validated = $request->validate([
            'pool_cycle_id' => ['required', 'integer'],
            'category' => ['required', 'in:besar,salai,langsir'],
            'harvest_date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:100'],
            'scale_count' => ['required', 'integer', 'min:0'],
            'extra_kg' => ['required', 'integer', 'min:0'],
        ]);

        $cycle = $request->user()
            ->fisheryPoolCycles()
            ->whereKey($validated['pool_cycle_id'])
            ->first();

        if (! $cycle) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak ditemukan.',
            ], 404);
        }

        $harvest = $cycle->harvests()->create([
            'category' => $validated['category'],
            'harvest_date' => $validated['harvest_date'],
            'name' => $validated['name'],
            'scale_count' => (int) $validated['scale_count'],
            'extra_kg' => (int) $validated['extra_kg'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data panen berhasil ditambahkan.',
            'data' => ['harvestId' => $harvest->id],
        ], 201);
    }

    /**
     * Update an existing harvest for a fishery pool cycle owned by the authenticated user.
     *
     * URL: POST /v1/fishery/harvest/edit
     *
     * Body: {
     *   "harvest_id": int,
     *   "pool_cycle_id": int,
     *   ...same fields as add
     * }
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'harvest_id' => ['required', 'integer'],
            'pool_cycle_id' => ['required', 'integer'],
            'category' => ['required', 'in:besar,salai,langsir'],
            'harvest_date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:100'],
            'scale_count' => ['required', 'integer', 'min:0'],
            'extra_kg' => ['required', 'integer', 'min:0'],
        ]);

        $cycle = $request->user()
            ->fisheryPoolCycles()
            ->whereKey($validated['pool_cycle_id'])
            ->first();

        if (! $cycle) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak ditemukan.',
            ], 404);
        }

        $harvest = $cycle->harvests()
            ->whereKey($validated['harvest_id'])
            ->first();

        if (! $harvest) {
            return response()->json([
                'success' => false,
                'message' => 'Data panen tidak ditemukan.',
            ], 404);
        }

        $harvest->update([
            'category' => $validated['category'],
            'harvest_date' => $validated['harvest_date'],
            'name' => $validated['name'],
            'scale_count' => (int) $validated['scale_count'],
            'extra_kg' => (int) $validated['extra_kg'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data panen berhasil diperbarui.',
            'data' => ['harvestId' => $harvest->id],
        ]);
    }

    public function updateHarvestPrice(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'price' => ['required', 'integer'],
            'harvest_id' => ['required', 'integer'],
            'pool_cycle_id' => ['required', 'integer'],
        ]);

        $cycle = $request->user()
            ->fisheryPoolCycles()
            ->whereKey($validated['pool_cycle_id'])
            ->first();

        if (! $cycle) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak ditemukan.',
            ], 404);
        }

        $harvest = $cycle->harvests()
            ->whereKey($validated['harvest_id'])
            ->first();

        if (! $harvest) {
            return response()->json([
                'success' => false,
                'message' => 'Data panen tidak ditemukan.',
            ], 404);
        }

        $harvest->update([
            'price' => $validated['price'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data harga panen berhasil diperbarui.',
            'data' => ['harvestId' => $harvest->id],
        ]);
    }

    public function updateHarvestScale(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'scale' => ['required', 'integer'],
            'harvest_id' => ['required', 'integer'],
            'pool_cycle_id' => ['required', 'integer'],
        ]);

        $cycle = $request->user()
            ->fisheryPoolCycles()
            ->whereKey($validated['pool_cycle_id'])
            ->first();

        if (! $cycle) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak ditemukan.',
            ], 404);
        }

        $harvest = $cycle->harvests()
            ->whereKey($validated['harvest_id'])
            ->first();

        if (! $harvest) {
            return response()->json([
                'success' => false,
                'message' => 'Data panen tidak ditemukan.',
            ], 404);
        }

        $harvest->update([
            'scale' => $validated['scale'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data skala timbangan panen berhasil diperbarui.',
            'data' => ['harvestId' => $harvest->id],
        ]);

    }
}
