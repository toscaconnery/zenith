<?php

namespace App\Http\Controllers\Fishery;

use App\Http\Controllers\Controller;
use App\Models\FisheryPool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FisheryPoolController extends Controller
{
    /**
     * Get a single fishery pool that the authenticated user can manage.
     *
     * URL: { id: int }
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $pool = $request->user()
            ->fisheryPools()
            ->whereKey($id)
            ->with('poolCycles')
            ->first();

        if (! $pool) {
            return response()->json([
                'success' => false,
                'message' => 'Kolam tidak ditemukan atau Anda tidak memiliki akses.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $pool,
        ]);
    }

    /**
     * List the fishery pools that the authenticated user can manage.
     *
     * Query: { withNoCycle?: bool }
     */
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()
            ->fisheryPools();

        if ($request->boolean('withNoCycle')) {
            $query->whereDoesntHave('poolCycles', function (Builder $subQuery) {
                $subQuery->whereIn('status', ['ongoing', 'partial_harvest']);
            });
        }

        $pools = $query->orderByDesc('id')->get();

        return response()->json([
            'success' => true,
            'data' => $pools,
        ]);
    }

    /**
     * Create a new fishery pool for the authenticated user.
     *
     * Body: { "name": string }
     *
     * Note: The authenticated user is automatically assigned to the new pool.
     * Additional users can be added via the pool users endpoint.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $pool = $request->user()
            ->fisheryPools()
            ->create([
                'name' => $validated['name'],
            ]);

        // Automatically assign the authenticated user to the new pool
        // $pool->users()->attach($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Kolam berhasil ditambahkan.',
            'data' => $pool,
        ], 201);
    }

    /**
     * Update the name of a fishery pool that the authenticated user has access to.
     *
     * URL: { id: int }
     * Body: { "name": string }
     */
    public function edit(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $pool = $request->user()
            ->fisheryPools()
            ->whereKey($id)
            ->first();

        if (! $pool) {
            return response()->json([
                'success' => false,
                'message' => 'Kolam tidak ditemukan atau Anda tidak memiliki akses.',
            ], 404);
        }

        $pool->update([
            'name' => $validated['name'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kolam berhasil diperbarui.',
            'data' => $pool,
        ]);
    }

    /**
     * Soft delete a fishery pool that the authenticated user has access to.
     *
     * URL: { id: int }
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $pool = $request->user()
            ->fisheryPools()
            ->whereKey($id)
            ->first();

        if (! $pool) {
            return response()->json([
                'success' => false,
                'message' => 'Kolam tidak ditemukan atau Anda tidak memiliki akses.',
            ], 404);
        }

        $pool->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kolam berhasil dihapus.',
        ]);
    }

    /**
     * Get all users that manage a fishery pool.
     *
     * URL: { id: int }
     */
    public function showUsers(Request $request, int $id): JsonResponse
    {
        $pool = $request->user()
            ->fisheryPools()
            ->whereKey($id)
            ->first();

        if (! $pool) {
            return response()->json([
                'success' => false,
                'message' => 'Kolam tidak ditemukan atau Anda tidak memiliki akses.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $pool->users,
        ]);
    }

    /**
     * Add a user to a fishery pool.
     *
     * URL: { id: int }
     * Query: { user_id: int }
     */
    public function addUser(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $pool = $request->user()
            ->fisheryPools()
            ->whereKey($id)
            ->first();

        if (! $pool) {
            return response()->json([
                'success' => false,
                'message' => 'Kolam tidak ditemukan atau Anda tidak memiliki akses.',
            ], 404);
        }

        $pool->users()->attach($validated['user_id']);

        return response()->json([
            'success' => true,
            'message' => 'Pengelola kolam berhasil ditambahkan.',
            'data' => $pool->users,
        ]);
    }

    /**
     * Remove a user from a fishery pool.
     *
     * URL: { id: int }
     * Query: { user_id: int }
     */
    public function removeUser(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $pool = $request->user()
            ->fisheryPools()
            ->whereKey($id)
            ->first();

        if (! $pool) {
            return response()->json([
                'success' => false,
                'message' => 'Kolam tidak ditemukan atau Anda tidak memiliki akses.',
            ], 404);
        }

        $pool->users()->detach($validated['user_id']);

        return response()->json([
            'success' => true,
            'message' => 'Pengelola kolam berhasil dihapus.',
        ]);
    }

    /**
     * Add selected user(s) to pool manager list
     *
     * URL: POST /v1/fishery/pool/assign-user
     * Body: { "pool_id": int, "email": string } - can be multiple emails
     */
    public function assignUserToPool(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => ['required', 'exists:fishery_pools,id'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        // Check if current logged in user has access to this pool_id
        $pool = $request->user()
            ->fisheryPools()
            ->whereKey($validated['pool_id'])
            ->first();

        if (!$pool) {
            return response()->json([
                'success' => false,
                'message' => 'Kolam tidak ditemukan atau Anda tidak memiliki akses.',
            ], 404);
        }

        // Check if user with that email exists in the users table
        $email = $request->input('email');
        $user = \App\Models\User::where('email', $email)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User dengan email tersebut tidak ditemukan.',
            ], 404);
        }

        // Check if user is already in the pool
        if ($pool->users->contains($user)) {
            return response()->json([
                'success' => false,
                'message' => 'User sudah merupakan pengelola kolam.',
            ], 422);
        }

        // Add user with that email to this pool
        $pool->users()->attach($user->id);

        return response()->json([
            'success' => true,
            'message' => 'User berhasil ditambahkan ke kolam.',
            'data' => $pool->users,
        ], 200);
    }
}
