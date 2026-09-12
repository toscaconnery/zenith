<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Fishery\FisheryPoolController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/v1/auth/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/v1/auth/register', [AuthController::class, 'register']);
Route::post('/v1/auth/login', [AuthController::class, 'login']);
Route::post('/v1/auth/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

// Fishery endpoints
Route::get('/v1/fishery/pool/list', [FisheryPoolController::class, 'index'])->middleware('auth:sanctum');
Route::get('/v1/fishery/pool/{id}', [FisheryPoolController::class, 'show'])->middleware('auth:sanctum');
Route::post('/v1/fishery/pool/add', [FisheryPoolController::class, 'store'])->middleware('auth:sanctum');
