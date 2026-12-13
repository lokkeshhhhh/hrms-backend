<?php

use App\Enums\Permission;
use App\Http\Controllers\Api\Hr\ManagedStorageController;
use App\Http\Middleware\FormatApiResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('storage')->middleware([FormatApiResponse::class, 'auth:sanctum', 'active.user', Permission::StorageManage->middleware()])
    ->controller(ManagedStorageController::class)->group(function () {
        Route::get('connections', 'connections');
        Route::post('connections', 'configure');
        Route::put('connections/{storageConnection}/credentials', 'rotate')->whereUuid('storageConnection');
        Route::post('connections/{storageConnection}/test', 'test')->whereUuid('storageConnection');
        Route::post('connections/{storageConnection}/migration-preflight', 'preflight')->whereUuid('storageConnection');
        Route::get('migrations', 'history');
        Route::post('migrations', 'start');
        Route::get('migrations/{storageMigration}', 'progress')->whereUuid('storageMigration');
        Route::get('migrations/{storageMigration}/items', 'items')->whereUuid('storageMigration');
        Route::post('migrations/{storageMigration}/retry', 'retry')->whereUuid('storageMigration');
        Route::post('migrations/{storageMigration}/cancel', 'cancel')->whereUuid('storageMigration');
        Route::delete('migrations/{storageMigration}/items/{storageMigrationItem}/source', 'cleanup')
            ->whereUuid(['storageMigration', 'storageMigrationItem'])->middleware(Permission::StorageSourceCleanup->middleware());
    });
