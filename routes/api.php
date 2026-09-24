<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Fishery\FisheryCycleController;
use App\Http\Controllers\Fishery\FisheryFeedController;
use App\Http\Controllers\Fishery\FisheryHarvestController;
use App\Http\Controllers\Fishery\FisheryHarvestItemController;
use App\Http\Controllers\Fishery\FisheryPoolController;
use App\Http\Controllers\Fishery\FisheryReportController;
use App\Http\Controllers\Fishery\FisheryReportExcelController;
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
Route::put('/v1/fishery/pool/edit/{id}', [FisheryPoolController::class, 'edit'])->middleware('auth:sanctum');
Route::delete('/v1/fishery/pool/{id}', [FisheryPoolController::class, 'destroy'])->middleware('auth:sanctum');

// Fishery feed endpoints (require an authenticated user; data is shared across users)
Route::get('/v1/fishery/feed/list', [FisheryFeedController::class, 'index'])->middleware('auth:sanctum');
Route::get('/v1/fishery/feed/{id}', [FisheryFeedController::class, 'show'])->middleware('auth:sanctum');
Route::post('/v1/fishery/feed/add', [FisheryFeedController::class, 'store'])->middleware('auth:sanctum');
Route::delete('/v1/fishery/feed/{id}', [FisheryFeedController::class, 'destroy'])->middleware('auth:sanctum');

// Fishery cycle endpoints
Route::get('/v1/fishery/cycle/list', [FisheryCycleController::class, 'index'])->middleware('auth:sanctum');
Route::post('/v1/fishery/cycle/add', [FisheryCycleController::class, 'store'])->middleware('auth:sanctum');
Route::get('/v1/fishery/cycle/{id}', [FisheryCycleController::class, 'show'])->middleware('auth:sanctum');
Route::get('/v1/fishery/cycle/expense/{cycleId}', [FisheryCycleController::class, 'expenses'])->middleware('auth:sanctum');

Route::post('/v1/fishery/cycle/expense/add', [FisheryCycleController::class, 'storeExpense'])->middleware('auth:sanctum');
Route::post('/v1/fishery/cycle/expense/edit', [FisheryCycleController::class, 'updateExpense'])->middleware('auth:sanctum');

Route::get('/v1/fishery/harvest/{cycleId}', [FisheryHarvestController::class, 'getHarvestByCycle'])->middleware('auth:sanctum');
Route::post('/v1/fishery/harvest-price', [FisheryHarvestController::class, 'updateHarvestPrice'])->middleware('auth:sanctum');

Route::get('/v1/fishery/harvest-item/{cycleId}', [FisheryHarvestItemController::class, 'getHarvestItemsByCycle'])->middleware('auth:sanctum');
Route::post('/v1/fishery/harvest-item/add', [FisheryHarvestItemController::class, 'store'])->middleware('auth:sanctum');
Route::post('/v1/fishery/harvest-item/edit', [FisheryHarvestItemController::class, 'update'])->middleware('auth:sanctum');    // probably need to update to harvest item

// Fishery report endpoints
Route::get('/v1/fishery/report/general/{cycleId}', [FisheryReportController::class, 'generalPageReport'])->middleware('auth:sanctum');
Route::get('/v1/fishery/report/excel/expense/{cycleId}', [FisheryReportExcelController::class, 'expenseExcelReport'])->middleware('auth:sanctum');
Route::get('/v1/fishery/report/excel/harvest/{cycleId}', [FisheryReportExcelController::class, 'harvestExcelReport'])->middleware('auth:sanctum');
// Route::get('/v1/fishery/report/profit/{cycleId}', [FisheryReportController::class, 'harvestReport'])->middleware('auth:sanctum');
