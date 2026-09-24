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

class FisheryHarvestItemController extends Controller
{
    /**
     * List the harvest items for a fishery pool cycle owned by the authenticated user.
     *
     * URL: { cycleId: int }
     */
    public function getHarvestItemByCycle(Request $request, int $cycleId): JsonResponse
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

        $harvestItems = $cycle->harvestItems()
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $harvestItems,
        ]);
    }

    /**
     * Create a new harvest for a fishery pool cycle owned by the authenticated user.
     *
     * URL: POST /v1/fishery/harvest-item/add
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
    public function store(Request $request): JsonResponse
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

        $harvestItem = $cycle->harvestItems()->create([
            'harvest_id' => $validated['harvest_id'],
            'category' => $validated['category'],
            'harvest_date' => $validated['harvest_date'],
            'name' => $validated['name'],
            'scale_count' => (int) $validated['scale_count'],
            'extra_kg' => (int) $validated['extra_kg'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data panen berhasil ditambahkan.',
            'data' => ['harvestItemId' => $harvestItem->id],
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
}
