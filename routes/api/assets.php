<?php

use App\Http\Controllers\Api\Assets\AssetController;
use App\Http\Controllers\Api\Assets\AssetTypeController;
use App\Http\Controllers\Api\Hr\EmployeePortalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
    Route::post('asset/toggle-status', [AssetController::class, 'toggleStatus'])->name('asset.toggleStatus')->middleware('permission:assets.asset.toggle_status');
    Route::get('asset-type', [AssetTypeController::class, 'index'])->name('assetType.index')->middleware(['permission:assets.asset_type.index', 'permission:asset_type_read']);
    Route::get('asset-type/create', [AssetTypeController::class, 'create'])->name('assetType.create')->middleware(['permission:assets.asset_type.create', 'permission:asset_type_read']);
    Route::post('asset-type/store', [AssetTypeController::class, 'store'])->name('assetType.store')->middleware(['permission:assets.asset_type.store', 'permission:asset_type_read']);
    Route::get('asset-type/{id}/edit', [AssetTypeController::class, 'edit'])->name('assetType.edit')->whereNumber('id')->middleware(['permission:assets.asset_type.edit', 'permission:asset_type_read']);
    Route::patch('asset-type/{id}', [AssetTypeController::class, 'update'])->name('assetType.update')->whereNumber('id')->middleware(['permission:assets.asset_type.update', 'permission:asset_type_read']);
    Route::post('asset-type/toggle-status', [AssetTypeController::class, 'toggleStatus'])->name('assetType.toggleStatus')->middleware(['permission:assets.asset_type.toggle_status', 'permission:asset_type_read']);
    Route::post('asset-type/fetch/code', [AssetTypeController::class, 'fetchAssetCode'])->name('assetType.fetchAssetCode')->middleware(['permission:assets.asset_type.fetch_asset_code', 'permission:asset_type_read']);
    Route::post('asset-type/stock/in', [AssetTypeController::class, 'stockIn'])->name('assetType.stockIn')->middleware(['permission:assets.asset_type.stock_in', 'permission:asset_type_read']);
    Route::post('asset-type/fetch/stock', [AssetTypeController::class, 'fetchStockList'])->name('assetType.fetchStockList')->middleware(['permission:assets.asset_type.fetch_stock_list', 'permission:asset_type_read']);
    Route::post('asset-type/mark/repaired', [AssetTypeController::class, 'markRepaired'])->name('assetType.markRepaired')->middleware(['permission:assets.asset_type.mark_repaired', 'permission:asset_type_read']);
    Route::post('asset-type/update/stock', [AssetTypeController::class, 'updateStockDetails'])->name('assetType.updateStockDetails')->middleware(['permission:assets.asset_type.update_stock_details', 'permission:asset_type_read']);
    Route::post('asset/assign', [AssetTypeController::class, 'assignAsset'])->name('asset.assignAsset')->middleware(['permission:assets.asset.assign_asset', 'permission:asset_type_read']);
    Route::get('asset', [AssetController::class, 'index'])->name('asset.index')->middleware(['permission:assets.asset.index', 'permission:asset_read']);
    Route::get('asset/create', [AssetController::class, 'create'])->name('asset.create')->middleware(['permission:assets.asset.create', 'permission:asset_read']);
    Route::post('asset/store', [AssetController::class, 'store'])->name('asset.store')->middleware(['permission:assets.asset.store', 'permission:asset_read']);
    Route::get('asset/{id}/edit', [AssetController::class, 'edit'])->name('asset.edit')->whereNumber('id')->middleware(['permission:assets.asset.edit', 'permission:asset_read']);
    Route::patch('asset/{id}', [AssetController::class, 'update'])->name('asset.update')->whereNumber('id')->middleware(['permission:assets.asset.update', 'permission:asset_read']);
    Route::post('asset/recover', [AssetController::class, 'recover'])->name('asset.recover')->middleware(['permission:assets.asset.recover', 'permission:asset_read']);
    Route::post('asset/expense/create', [AssetController::class, 'createRepairExpense'])->name('asset.createRepairExpense')->middleware(['permission:assets.asset.create_repair_expense', 'permission:asset_read']);
    Route::get('asset/expenses', [AssetController::class, 'repairExpenses'])->name('asset.repairExpenses')->middleware(['permission:assets.asset.repair_expenses', 'permission:asset_read']);
    Route::get('asset/expenses/{id}/edit', [AssetController::class, 'editRepairExpenses'])->name('asset.editRepairExpenses')->whereNumber('id')->middleware(['permission:assets.asset.edit_repair_expenses', 'permission:asset_read']);
    Route::patch('asset/expenses/{id}/update', [AssetController::class, 'updateRepairExpenses'])->name('asset.updateRepairExpenses')->whereNumber('id')->middleware(['permission:assets.asset.update_repair_expenses', 'permission:asset_read']);
    Route::post('asset/fetch/type', [AssetController::class, 'fetchAssetType'])->name('asset.fetchAssetType')->middleware(['permission:assets.asset.fetch_asset_type', 'permission:asset_read']);
    Route::post('asset/fetch/stock', [AssetController::class, 'fetchAssetStock'])->name('asset.fetchAssetStock')->middleware(['permission:assets.asset.fetch_asset_stock', 'permission:asset_read']);
    Route::post('asset/mark/consumed', [AssetController::class, 'markConsumed'])->name('asset.markConsumed')->middleware(['permission:assets.asset.mark_consumed', 'permission:asset_read']);
    Route::get('asset/assigned', [EmployeePortalController::class, 'assignedAssets'])->name('assignedAssets')->middleware('permission:assets.assigned_assets');
    Route::post('asset/consumed', [EmployeePortalController::class, 'markConsumed'])->name('markAssetConsumed')->middleware('permission:assets.mark_asset_consumed');
});
