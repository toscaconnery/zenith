<?php

namespace App\Http\Controllers\Fishery;

use App\Http\Controllers\Controller;
use App\Models\FisheryPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FisheryPeriodController extends Controller
{
    /**
     * List available cycle to be selected in period-add page.
     * Only cycles that are not yet assigned to any period are returned.
     * 
     * URL: GET /v1/fishery/period/available-cycle
     * 
     */
    public function getAvailableCycle(Request $request): JsonResponse
    {
        $cycles = $request->user()
            ->fisheryPoolCycles()
            ->with('pool')
            ->whereDoesntHave('periodCycles')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $cycles,
        ]);
    }

    /**
     * List all periods.
     * 
     * URL: GET /v1/fishery/period/list
     * 
     */
    public function list(Request $request): JsonResponse
    {
        $periods = FisheryPeriod::with('periodCycles')
            ->with('poolCycles')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $periods,
        ]);
    }

    /**
     * Create a new period
     *
     * URL: POST /v1/fishery/period/add
     *
     * Body: {
     *   "label": string,
     *   "selected_cycles": array of int|object, id (or object containing id)
     *                       of fishery_pool_cycles owned by the user
     * }
     */
    public function createPeriod(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'selected_cycles' => ['required', 'array', 'min:1'],
            'selected_cycles.*' => ['required'],
            'label' => ['required', 'string', 'max:100'],
        ]);

        $cycleIds = collect($validated['selected_cycles'])
            ->map(fn ($cycle) => is_array($cycle) ? ($cycle['id'] ?? null) : $cycle)
            ->filter(fn ($id) => $id !== null)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($cycleIds->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak valid.',
            ], 422);
        }

        $cycles = $request->user()
            ->fisheryPoolCycles()
            ->whereKey($cycleIds->all())
            ->whereDoesntHave('periodCycles')
            ->get();

        if ($cycles->count() !== $cycleIds->count()) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak ditemukan atau sudah termasuk dalam periode lain.',
            ], 422);
        }

        $period = DB::transaction(function () use ($validated, $cycles) {
            $period = FisheryPeriod::create([
                'label' => $validated['label'],
                'start_date' => null,
                'end_date' => null,
            ]);

            $period->poolCycles()->attach($cycles->pluck('id')->all());

            return $period;
        });

        return response()->json([
            'success' => true,
            'message' => 'Periode berhasil ditambahkan.',
            'data' => $period->load('poolCycles'),
        ], 201);
    }

    /**
     * Get period details
     * 
     * URL: GET /v1/fishery/period/{id}
     * 
     */
    public function detail(Request $request, int $id): JsonResponse
    {
        $period = FisheryPeriod::with([
                'periodCycles',
                'poolCycles.expenses.feed',
                'poolCycles.harvests',
                'poolCycles.harvests.harvestItems',
            ])
            ->whereKey($id)
            ->first();

        return response()->json([
            'success' => true,
            'data' => $period,
        ]);
    }

}
