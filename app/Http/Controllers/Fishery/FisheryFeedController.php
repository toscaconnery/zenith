<?php

namespace App\Http\Controllers\Fishery;

use App\Http\Controllers\Controller;
use App\Models\FisheryFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FisheryFeedController extends Controller
{
    /**
     * List all fishery feeds.
     */
    public function index(Request $request): JsonResponse
    {
        $feeds = FisheryFeed::orderBy('id')->get();

        return response()->json([
            'success' => true,
            'data' => $feeds,
        ]);
    }

    /**
     * Get a single fishery feed.
     *
     * URL: { id: int }
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $feed = FisheryFeed::whereKey($id)->first();

        if (! $feed) {
            return response()->json([
                'success' => false,
                'message' => 'Pakan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $feed,
        ]);
    }

    /**
     * Create a new fishery feed.
     *
     * Body: { "name": string, "type": "float"|"sink", "weight": int }
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['nullable', 'in:float,sink'],
            'weight' => ['nullable', 'integer', 'min:0'],
        ]);

        $feed = FisheryFeed::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Pakan berhasil ditambahkan.',
            'data' => $feed,
        ], 201);
    }

    /**
     * Edit a new fishery feed.
     *
     * Body: { "id": integer, "name": string, "type": "float"|"sink", "weight": int }
     */
    public function edit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['nullable', 'in:float,sink'],
            'weight' => ['nullable', 'integer', 'min:0'],
        ]);

        // $feed = FisheryFeed::create($validated);
        $feed = FisheryFeed::findOrFail($validated['id']);
        $feed->name = $validated['name'];
        $feed->type = $validated['type'];
        $feed->weight = $validated['weight'];

        $feed->save();

        return response()->json([
            'success' => true,
            'message' => 'Pakan berhasil diedit.',
            'data' => $feed,
        ], 201);
    }

    /**
     * Soft delete a fishery feed.
     *
     * URL: { id: int }
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $feed = FisheryFeed::whereKey($id)->first();

        if (! $feed) {
            return response()->json([
                'success' => false,
                'message' => 'Pakan tidak ditemukan.',
            ], 404);
        }

        $feed->delete();

        return response()->json([
            'success' => true,
            'message' => 'Pakan berhasil dihapus.',
        ]);
    }
}
