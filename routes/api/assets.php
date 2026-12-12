<?php

use App\Enums\Permission;
use App\Http\Controllers\Api\Assets\AssetController;
use App\Http\Controllers\Api\Assets\AssetTypeController;
use App\Http\Controllers\Api\Hr\EmployeePortalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
    Route::post('asset/toggle-status', [AssetController::class, 'toggleStatus'])->name('asset.toggleStatus')->middleware(Permission::AssetsAssetToggleStatus->middleware());
    Route::get('asset-type', [AssetTypeController::class, 'index'])->name('assetType.index')->middleware([Permission::AssetsAssetTypeIndex->middleware(), Permission::AssetTypeRead->middleware()]);
    Route::get('asset-type/create', [AssetTypeController::class, 'create'])->name('assetType.create')->middleware([Permission::AssetsAssetTypeCreate->middleware(), Permission::AssetTypeRead->middleware()]);
    Route::post('asset-type/store', [AssetTypeController::class, 'store'])->name('assetType.store')->middleware([Permission::AssetsAssetTypeStore->middleware(), Permission::AssetTypeRead->middleware()]);
    Route::get('asset-type/{id}/edit', [AssetTypeController::class, 'edit'])->name('assetType.edit')->whereNumber('id')->middleware([Permission::AssetsAssetTypeEdit->middleware(), Permission::AssetTypeRead->middleware()]);
    Route::patch('asset-type/{id}', [AssetTypeController::class, 'update'])->name('assetType.update')->whereNumber('id')->middleware([Permission::AssetsAssetTypeUpdate->middleware(), Permission::AssetTypeRead->middleware()]);
    Route::post('asset-type/toggle-status', [AssetTypeController::class, 'toggleStatus'])->name('assetType.toggleStatus')->middleware([Permission::AssetsAssetTypeToggleStatus->middleware(), Permission::AssetTypeRead->middleware()]);
    Route::post('asset-type/fetch/code', [AssetTypeController::class, 'fetchAssetCode'])->name('assetType.fetchAssetCode')->middleware([Permission::AssetsAssetTypeFetchAssetCode->middleware(), Permission::AssetTypeRead->middleware()]);
    Route::post('asset-type/stock/in', [AssetTypeController::class, 'stockIn'])->name('assetType.stockIn')->middleware([Permission::AssetsAssetTypeStockIn->middleware(), Permission::AssetTypeRead->middleware()]);
    Route::post('asset-type/fetch/stock', [AssetTypeController::class, 'fetchStockList'])->name('assetType.fetchStockList')->middleware([Permission::AssetsAssetTypeFetchStockList->middleware(), Permission::AssetTypeRead->middleware()]);
    Route::post('asset-type/mark/repaired', [AssetTypeController::class, 'markRepaired'])->name('assetType.markRepaired')->middleware([Permission::AssetsAssetTypeMarkRepaired->middleware(), Permission::AssetTypeRead->middleware()]);
    Route::post('asset-type/update/stock', [AssetTypeController::class, 'updateStockDetails'])->name('assetType.updateStockDetails')->middleware([Permission::AssetsAssetTypeUpdateStockDetails->middleware(), Permission::AssetTypeRead->middleware()]);
    Route::post('asset/assign', [AssetTypeController::class, 'assignAsset'])->name('asset.assignAsset')->middleware([Permission::AssetsAssetAssignAsset->middleware(), Permission::AssetTypeRead->middleware()]);
    Route::get('asset', [AssetController::class, 'index'])->name('asset.index')->middleware([Permission::AssetsAssetIndex->middleware(), Permission::AssetRead->middleware()]);
    Route::get('asset/create', [AssetController::class, 'create'])->name('asset.create')->middleware([Permission::AssetsAssetCreate->middleware(), Permission::AssetRead->middleware()]);
    Route::post('asset/store', [AssetController::class, 'store'])->name('asset.store')->middleware([Permission::AssetsAssetStore->middleware(), Permission::AssetRead->middleware()]);
    Route::get('asset/{id}/edit', [AssetController::class, 'edit'])->name('asset.edit')->whereNumber('id')->middleware([Permission::AssetsAssetEdit->middleware(), Permission::AssetRead->middleware()]);
    Route::patch('asset/{id}', [AssetController::class, 'update'])->name('asset.update')->whereNumber('id')->middleware([Permission::AssetsAssetUpdate->middleware(), Permission::AssetRead->middleware()]);
    Route::post('asset/recover', [AssetController::class, 'recover'])->name('asset.recover')->middleware([Permission::AssetsAssetRecover->middleware(), Permission::AssetRead->middleware()]);
    Route::post('asset/expense/create', [AssetController::class, 'createRepairExpense'])->name('asset.createRepairExpense')->middleware([Permission::AssetsAssetCreateRepairExpense->middleware(), Permission::AssetRead->middleware()]);
    Route::get('asset/expenses', [AssetController::class, 'repairExpenses'])->name('asset.repairExpenses')->middleware([Permission::AssetsAssetRepairExpenses->middleware(), Permission::AssetRead->middleware()]);
    Route::get('asset/expenses/{id}/edit', [AssetController::class, 'editRepairExpenses'])->name('asset.editRepairExpenses')->whereNumber('id')->middleware([Permission::AssetsAssetEditRepairExpenses->middleware(), Permission::AssetRead->middleware()]);
    Route::patch('asset/expenses/{id}/update', [AssetController::class, 'updateRepairExpenses'])->name('asset.updateRepairExpenses')->whereNumber('id')->middleware([Permission::AssetsAssetUpdateRepairExpenses->middleware(), Permission::AssetRead->middleware()]);
    Route::post('asset/fetch/type', [AssetController::class, 'fetchAssetType'])->name('asset.fetchAssetType')->middleware([Permission::AssetsAssetFetchAssetType->middleware(), Permission::AssetRead->middleware()]);
    Route::post('asset/fetch/stock', [AssetController::class, 'fetchAssetStock'])->name('asset.fetchAssetStock')->middleware([Permission::AssetsAssetFetchAssetStock->middleware(), Permission::AssetRead->middleware()]);
    Route::post('asset/mark/consumed', [AssetController::class, 'markConsumed'])->name('asset.markConsumed')->middleware([Permission::AssetsAssetMarkConsumed->middleware(), Permission::AssetRead->middleware()]);
    Route::get('asset/assigned', [EmployeePortalController::class, 'assignedAssets'])->name('assignedAssets')->middleware(Permission::AssetsAssignedAssets->middleware());
    Route::post('asset/consumed', [EmployeePortalController::class, 'markConsumed'])->name('markAssetConsumed')->middleware(Permission::AssetsMarkAssetConsumed->middleware());
});
