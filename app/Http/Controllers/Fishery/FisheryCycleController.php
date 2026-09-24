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

class FisheryCycleController extends Controller
{
    /**
     * List the fishery pool cycles for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $cycles = $request->user()
            ->fisheryPoolCycles()
            ->with('pool')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $cycles,
        ]);
    }

    /**
     * Get a single fishery pool cycle for the authenticated user.
     *
     * URL: { id: int }
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $cycle = $request->user()
            ->fisheryPoolCycles()
            ->with('pool')
            ->whereKey($id)
            ->first();

        if (! $cycle) {
            return response()->json([
                'success' => false,
                'message' => 'Siklus tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $cycle,
        ]);
    }

    /**
     * List the expenses for a fishery pool cycle owned by the authenticated user.
     *
     * URL: { cycleId: int }
     */
    public function expenses(Request $request, int $cycleId): JsonResponse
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

        $expenses = $cycle->expenses()
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $expenses,
        ]);
    }

    /**
     * Create a new expense for a fishery pool cycle owned by the authenticated user.
     *
     * URL: POST /v1/fishery/cycle/expense/add
     *
     * Body: {
     *   "pool_cycle_id": int,
     *   "category": "bibit"|"pakan"|"umum",
     *   "feed_id"?: int|null,
     *   "description": string,
     *   "expense_date"?: "Y-m-d",
     *   "volume": numeric,
     *   "unit"?: string,
     *   "unit_price": numeric
     * }
     */
    public function storeExpense(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_cycle_id' => ['required', 'integer'],
            'category' => ['required', 'in:bibit,pakan,umum'],
            'feed_id' => ['nullable', 'integer'],
            'description' => ['required', 'string', 'max:255'],
            'expense_date' => ['nullable', 'date'],
            'volume' => ['required', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:20'],
            'unit_price' => ['required', 'numeric', 'min:0'],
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

        $volume = (float) $validated['volume'];
        $unitPrice = (float) $validated['unit_price'];

        $expense = $cycle->expenses()->create([
            'category' => $validated['category'],
            'feed_id' => $validated['feed_id'] ?? null,
            'description' => $validated['description'],
            'expense_date' => $validated['expense_date'] ?? null,
            'volume' => $volume,
            'unit' => $validated['unit'] ?? null,
            'unit_price' => $unitPrice,
            'amount' => $volume * $unitPrice,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Biaya berhasil ditambahkan.',
            'data' => ['expenseId' => $expense->id],
        ], 201);
    }

    /**
     * Update an existing expense for a fishery pool cycle owned by the authenticated user.
     *
     * URL: POST /v1/fishery/cycle/expense/edit
     *
     * Body: {
     *   "expense_id": int,
     *   "pool_cycle_id": int,
     *   ...same fields as add
     * }
     */
    public function updateExpense(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'expense_id' => ['required', 'integer'],
            'pool_cycle_id' => ['required', 'integer'],
            'category' => ['required', 'in:bibit,pakan,umum'],
            'feed_id' => ['nullable', 'integer'],
            'description' => ['required', 'string', 'max:255'],
            'expense_date' => ['nullable', 'date'],
            'volume' => ['required', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:20'],
            'unit_price' => ['required', 'numeric', 'min:0'],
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

        $expense = $cycle->expenses()
            ->whereKey($validated['expense_id'])
            ->first();

        if (! $expense) {
            return response()->json([
                'success' => false,
                'message' => 'Biaya tidak ditemukan.',
            ], 404);
        }

        $volume = (float) $validated['volume'];
        $unitPrice = (float) $validated['unit_price'];

        $expense->update([
            'category' => $validated['category'],
            'feed_id' => $validated['feed_id'] ?? null,
            'description' => $validated['description'],
            'expense_date' => $validated['expense_date'] ?? null,
            'volume' => $volume,
            'unit' => $validated['unit'] ?? null,
            'unit_price' => $unitPrice,
            'amount' => $volume * $unitPrice,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Biaya berhasil diperbarui.',
            'data' => ['expenseId' => $expense->id],
        ]);
    }

    // DELETED
    /**
     * List the harvests for a fishery pool cycle owned by the authenticated user.
     *
     * URL: { cycleId: int }
     */
    // public function harvests(Request $request, int $cycleId): JsonResponse
    // {
    //     $cycle = $request->user()
    //         ->fisheryPoolCycles()
    //         ->whereKey($cycleId)
    //         ->first();

    //     if (! $cycle) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Siklus tidak ditemukan.',
    //         ], 404);
    //     }

    //     $harvests = $cycle->harvests()
    //         ->orderBy('id')
    //         ->get();

    //     return response()->json([
    //         'success' => true,
    //         'data' => $harvests,
    //     ]);
    // }

    // DELETED
    /**
     * Create a new harvest for a fishery pool cycle owned by the authenticated user.
     *
     * URL: POST /v1/fishery/cycle/harvest/add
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
    // public function storeHarvest(Request $request): JsonResponse
    // {
    //     $validated = $request->validate([
    //         'pool_cycle_id' => ['required', 'integer'],
    //         'category' => ['required', 'in:besar,salai,langsir'],
    //         'harvest_date' => ['required', 'date'],
    //         'name' => ['required', 'string', 'max:100'],
    //         'scale_count' => ['required', 'integer', 'min:0'],
    //         'extra_kg' => ['required', 'integer', 'min:0'],
    //     ]);

    //     $cycle = $request->user()
    //         ->fisheryPoolCycles()
    //         ->whereKey($validated['pool_cycle_id'])
    //         ->first();

    //     if (! $cycle) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Siklus tidak ditemukan.',
    //         ], 404);
    //     }

    //     $harvest = $cycle->harvests()->create([
    //         'category' => $validated['category'],
    //         'harvest_date' => $validated['harvest_date'],
    //         'name' => $validated['name'],
    //         'scale_count' => (int) $validated['scale_count'],
    //         'extra_kg' => (int) $validated['extra_kg'],
    //     ]);

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'Data panen berhasil ditambahkan.',
    //         'data' => ['harvestId' => $harvest->id],
    //     ], 201);
    // }

    // DELETED
    /**
     * Update an existing harvest for a fishery pool cycle owned by the authenticated user.
     *
     * URL: POST /v1/fishery/cycle/harvest/edit
     *
     * Body: {
     *   "harvest_id": int,
     *   "pool_cycle_id": int,
     *   ...same fields as add
     * }
     */
    // public function updateHarvest(Request $request): JsonResponse
    // {
    //     $validated = $request->validate([
    //         'harvest_id' => ['required', 'integer'],
    //         'pool_cycle_id' => ['required', 'integer'],
    //         'category' => ['required', 'in:besar,salai,langsir'],
    //         'harvest_date' => ['required', 'date'],
    //         'name' => ['required', 'string', 'max:100'],
    //         'scale_count' => ['required', 'integer', 'min:0'],
    //         'extra_kg' => ['required', 'integer', 'min:0'],
    //     ]);

    //     $cycle = $request->user()
    //         ->fisheryPoolCycles()
    //         ->whereKey($validated['pool_cycle_id'])
    //         ->first();

    //     if (! $cycle) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Siklus tidak ditemukan.',
    //         ], 404);
    //     }

    //     $harvest = $cycle->harvests()
    //         ->whereKey($validated['harvest_id'])
    //         ->first();

    //     if (! $harvest) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Data panen tidak ditemukan.',
    //         ], 404);
    //     }

    //     $harvest->update([
    //         'category' => $validated['category'],
    //         'harvest_date' => $validated['harvest_date'],
    //         'name' => $validated['name'],
    //         'scale_count' => (int) $validated['scale_count'],
    //         'extra_kg' => (int) $validated['extra_kg'],
    //     ]);

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'Data panen berhasil diperbarui.',
    //         'data' => ['harvestId' => $harvest->id],
    //     ]);
    // }

    /**
     * Create a new fishery pool cycle for the authenticated user,
     * and add the seed (bibit) expense to it.
     *
     * Body: {
     *   "pool_id": int,
     *   "seed_date": "Y-m-d",
     *   "label": string,
     *   "seed_count": int,
     *   "seed_price": numeric
     * }
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => ['required', 'integer'],
            'seed_date' => ['required', 'date'],
            'label' => ['required', 'string', 'max:100'],
            'seed_count' => ['required', 'integer', 'min:1'],
            'seed_price' => ['required', 'numeric', 'min:0'],
        ]);

        $pool = $request->user()
            ->fisheryPools()
            ->whereKey($validated['pool_id'])
            ->first();

        if (! $pool) {
            return response()->json([
                'success' => false,
                'message' => 'Kolam tidak ditemukan.',
            ], 404);
        }

        $seedCount = (int) $validated['seed_count'];
        $seedPrice = (float) $validated['seed_price'];

        $cycle = DB::transaction(function () use ($request, $pool, $validated, $seedCount, $seedPrice) {
            $cycle = $request->user()->fisheryPoolCycles()->create([
                'pool_id' => $pool->id,
                'label' => $validated['label'],
                'seed_date' => $validated['seed_date'],
                'seed_count' => $seedCount,
                'seed_price' => $seedPrice,
                'status' => 'ongoing',
                'end_date' => null,
            ]);

            $cycle->expenses()->create([
                'category' => 'bibit',
                'feed_id' => null,
                'description' => 'Bibit',
                'expense_date' => $validated['seed_date'],
                'volume' => $seedCount,
                'unit' => 'Ekor',
                'unit_price' => $seedPrice,
                'amount' => (int) $seedPrice * $seedCount,
            ]);

            $cycle->harvest()->create([
                'adult_price' => 0,
                'smoked_price' => 0,
                'transfer_price' => 0
            ]);

            return $cycle;
        });

        return response()->json([
            'success' => true,
            'message' => 'Siklus berhasil ditambahkan.',
            'data' => $cycle,
        ], 201);
    }

    /**
     * Format a date as an Indonesian long date, e.g. "12 September 2026".
     */
    private function formatDateIDN(Carbon $date): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return $date->day.' '.$months[$date->month].' '.$date->year;
    }
}
