<?php

namespace App\Http\Controllers\Fishery;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FisheryUserController extends Controller
{
    /**
     * Get current active user profile
     *
     * URL: GET /v1/fishery/user/profile
     */
    public function getProfile(Request $request): JsonResponse
    {
        $user = Auth::user(); 

        return response()->json([
            'success' => true,
            'data' => $user,
        ]);
    }


    /**
     * Update current user's password
     *
     * URL: POST /v1/fishery/user/update-password
     *
     * Body: {
     *   "password": string,
     * }
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        $request->user()->update([
            'password' => $validated['password'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diubah.',
        ], 200);
    }

    /**
     * Update current user's profile
     *
     * URL: POST /v1/fishery/user/update-profile
     *
     * Body: {
     *   "name": string,
     *   "email": string,
     * }
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        ]);

        $request->user()->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diubah.',
        ], 200);
    }
}
