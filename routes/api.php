<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Fishery\FisheryCycleController;
use App\Http\Controllers\Fishery\FisheryFeedController;
use App\Http\Controllers\Fishery\FisheryHarvestController;
use App\Http\Controllers\Fishery\FisheryHarvestItemController;
use App\Http\Controllers\Fishery\FisheryPeriodController;
use App\Http\Controllers\Fishery\FisheryPoolController;
use App\Http\Controllers\Fishery\FisheryReportController;
use App\Http\Controllers\Fishery\FisheryReportExcelController;
use App\Http\Controllers\Fishery\FisheryUserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/auth')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    })->middleware('auth:sanctum');

    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

// Fishery endpoints
Route::prefix('v1/fishery')->middleware('auth:sanctum')->group(function () {
    // Fishery pool endpoints
    Route::prefix('pool')->group(function () {
        Route::post('/assign-user', [FisheryPoolController::class, 'assignUserToPool']);
        Route::get('/list', [FisheryPoolController::class, 'index']);
        Route::get('/{id}', [FisheryPoolController::class, 'show']);
        Route::post('/add', [FisheryPoolController::class, 'store']);
        Route::put('/edit/{id}', [FisheryPoolController::class, 'edit']);
        Route::delete('/{id}', [FisheryPoolController::class, 'destroy']);

        // Pool users (managers) endpoints
        Route::get('/users/{id}', [FisheryPoolController::class, 'showUsers']);
        Route::post('/users/{id}/add', [FisheryPoolController::class, 'addUser']);
        Route::post('/users/{id}/remove', [FisheryPoolController::class, 'removeUser']);
    });

    // Fishery feed endpoints (require an authenticated user; data is shared across users)
    Route::prefix('feed')->group(function () {
        Route::get('/list', [FisheryFeedController::class, 'index']);
        Route::get('/{id}', [FisheryFeedController::class, 'show']);
        Route::post('/add', [FisheryFeedController::class, 'store']);
        Route::post('/edit', [FisheryFeedController::class, 'edit']);
        Route::delete('/{id}', [FisheryFeedController::class, 'destroy']);
    });

    // Fishery cycle endpoints
    Route::prefix('cycle')->group(function () {
        Route::get('/feeds-used/{cycleId}', [FisheryCycleController::class, 'feedsUsed']);

        Route::get('/list', [FisheryCycleController::class, 'index']);
        Route::post('/add', [FisheryCycleController::class, 'store']);
        Route::post('/feed-target/{id}', [FisheryCycleController::class, 'updateFeedTarget']);
        Route::get('/{id}', [FisheryCycleController::class, 'show']);

        Route::get('/end/{id}', [FisheryCycleController::class, 'end']);

        Route::prefix('expense')->group(function () {
            Route::get('/{cycleId}', [FisheryCycleController::class, 'expenses']);
            Route::post('/add', [FisheryCycleController::class, 'storeExpense']);
            Route::post('/edit', [FisheryCycleController::class, 'updateExpense']);
        });
    });

    Route::prefix('period')->group(function () {
        Route::get('/available-cycle', [FisheryPeriodController::class, 'getAvailableCycle']);
        Route::post('/add', [FisheryPeriodController::class, 'createPeriod']);
        Route::get('/list', [FisheryPeriodController::class, 'list']);
        Route::get('/{id}', [FisheryPeriodController::class, 'detail']);
    });

    Route::prefix('user')->group(function () {
        Route::get('profile', [FisheryUserController::class, 'getProfile']);
        Route::post('update-password', [FisheryUserController::class, 'updatePassword']);
        Route::post('update-profile', [FisheryUserController::class, 'updateProfile']);
    });

    // Fishery harvest endpoints
    Route::post('/harvest/new', [FisheryHarvestController::class, 'createNewHarvest']);
    Route::get('/harvest/{cycleId}', [FisheryHarvestController::class, 'getHarvestsByCycle']);
    Route::post('/harvest-price', [FisheryHarvestController::class, 'updateHarvestPrice']);
    Route::post('/harvest-scale', [FisheryHarvestController::class, 'updateHarvestScale']);

    Route::get('/harvest-item/{cycleId}', [FisheryHarvestItemController::class, 'getHarvestItemsByCycle']);
    Route::post('/harvest-item/add', [FisheryHarvestItemController::class, 'store']);
    Route::post('/harvest-item/edit', [FisheryHarvestItemController::class, 'update']); // probably need to update to harvest item

    // Fishery report endpoints
    Route::prefix('report')->group(function () {
        Route::get('/general/{cycleId}', [FisheryReportController::class, 'generalPageReport']);

        Route::get('/excel-dummy/recap/{cycleId}', [FisheryReportExcelController::class, 'checkExcelReport']);

        Route::prefix('excel')->group(function () {
            Route::get('/expense/{cycleId}', [FisheryReportExcelController::class, 'expenseExcelReport']);
            Route::get('/harvest/{cycleId}', [FisheryReportExcelController::class, 'harvestExcelReport']);
            Route::get('/profit/{cycleId}', [FisheryReportExcelController::class, 'profitExcelReport']);
            Route::get('/recap/{cycleId}', [FisheryReportExcelController::class, 'recapExcelReport']);
            Route::get('/summary/{cycleId}', [FisheryReportExcelController::class, 'summaryExcelReport']);
            Route::get('/period/expense/{periodId}', [FisheryReportExcelController::class, 'periodExpenseExcelReport']);
            Route::get('/period/harvest/{periodId}', [FisheryReportExcelController::class, 'periodHarvestExcelReport']);
            Route::get('/period/recap/{periodId}', [FisheryReportExcelController::class, 'periodRecapExcelReport']);
            Route::get('/period/summary/{periodId}', [FisheryReportExcelController::class, 'periodSummaryExcelReport']);
            Route::get('/period/all/{periodId}', [FisheryReportExcelController::class, 'periodCombinedExcelReport']);
        });
    });
    // Route::get('/profit/{cycleId}', [FisheryReportController::class, 'harvestReport']);
});
