<?php

use App\Http\Controllers\Api\ClinicalRequestController;
use App\Http\Controllers\Api\InventoryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Clinical requests.
    Route::post(
        '/clinical-requests',
        [ClinicalRequestController::class, 'store']
    )->name('clinical-requests.store');

    Route::get(
        '/clinical-requests',
        [ClinicalRequestController::class, 'index']
    )->name('clinical-requests.index');

    Route::get(
        '/clinical-requests/{id}',
        [ClinicalRequestController::class, 'show']
    )->whereNumber('id')
     ->name('clinical-requests.show');

    Route::post(
        '/clinical-requests/{id}/submit',
        [ClinicalRequestController::class, 'submit']
    )->whereNumber('id')
     ->name('clinical-requests.submit');

    // Store hierarchy.
    Route::get(
        '/inventories',
        [InventoryController::class, 'stores']
    )->name('inventories.index');

    Route::post(
        '/inventories',
        [InventoryController::class, 'createStore']
    )->name('inventories.store');

    // Shared item catalogue.
    Route::get(
        '/inventory-items',
        [InventoryController::class, 'items']
    )->name('inventory-items.index');

    Route::post(
        '/inventory-items',
        [InventoryController::class, 'createItem']
    )->name('inventory-items.store');

    // Store-specific stock balances.
    Route::get(
        '/inventories/{inventoryId}/balances',
        [InventoryController::class, 'balances']
    )->name('inventories.balances');

    // Stock operations.
    Route::post(
        '/stock/receive',
        [InventoryController::class, 'receive']
    )->name('stock.receive');

    Route::post(
        '/stock/transfer',
        [InventoryController::class, 'transfer']
    )->name('stock.transfer');

    Route::post(
        '/stock/issue',
        [InventoryController::class, 'issue']
    )->name('stock.issue');

    Route::post(
        '/stock/adjust',
        [InventoryController::class, 'adjust']
    )->name('stock.adjust');

    // Stock transaction ledger.
    Route::get(
        '/stock/transactions',
        [InventoryController::class, 'transactions']
    )->name('stock.transactions');

	Route::post(
		'/clinical-requests/{id}/reserve',
		[ClinicalRequestController::class, 'reserve']
	);

	Route::post(
		'/clinical-requests/{id}/fulfill',
		[ClinicalRequestController::class, 'fulfill']
	);

});
