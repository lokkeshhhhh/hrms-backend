<?php

use App\Enums\Permission;
use App\Http\Controllers\Api\Timelogs\AdminTimelogController;
use App\Http\Controllers\Api\Timelogs\TimelogController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
    Route::post('timelog/changeStatus', [AdminTimelogController::class, 'changeStatus'])->name('timelog.changeStatus')->middleware(Permission::TimelogsTimelogChangeStatus->middleware());
    Route::post('timelog/fetch-timelog-records', [AdminTimelogController::class, 'fetchTimelogRecords'])->name('timelog.fetchTimelogRecords')->middleware(Permission::TimelogsTimelogFetchTimelogRecords->middleware());
    Route::post('timelog/change-request-status', [AdminTimelogController::class, 'changeRequestStatus'])->name('timelog.changeRequestStatus')->middleware(Permission::TimelogsTimelogChangeRequestStatus->middleware());
    Route::get('timelog', [TimelogController::class, 'index'])->name('timelog.index')->middleware([Permission::TimelogsTimelogIndex->middleware(), Permission::TimelogRead->middleware()]);
    Route::get('timelog/create', [TimelogController::class, 'create'])->name('timelog.create')->middleware([Permission::TimelogsTimelogCreate->middleware(), Permission::TimelogRead->middleware()]);
    Route::post('timelog/store', [TimelogController::class, 'store'])->name('timelog.store')->middleware([Permission::TimelogsTimelogStore->middleware(), Permission::TimelogRead->middleware()]);
    Route::get('resubmit-timelog/{id}/edit', [TimelogController::class, 'resubmitEdit'])->name('timelog.resubmitEdit')->whereNumber('id')->middleware([Permission::TimelogsTimelogResubmitEdit->middleware(), Permission::TimelogRead->middleware()]);
    Route::patch('resubmit-timelog/{id}', [TimelogController::class, 'resubmitUpdate'])->name('timelog.resubmitUpdate')->whereNumber('id')->middleware([Permission::TimelogsTimelogResubmitUpdate->middleware(), Permission::TimelogRead->middleware()]);
    Route::get('timelog/{id}/edit', [TimelogController::class, 'edit'])->name('timelog.edit')->whereNumber('id')->middleware([Permission::TimelogsTimelogEdit->middleware(), Permission::TimelogRead->middleware()]);
    Route::patch('timelog/{id}', [TimelogController::class, 'update'])->name('timelog.update')->whereNumber('id')->middleware([Permission::TimelogsTimelogUpdate->middleware(), Permission::TimelogRead->middleware()]);
    Route::post('timelog/fetch-tasks', [TimelogController::class, 'fetchTasks'])->name('timelog.fetchTasks')->middleware([Permission::TimelogsTimelogFetchTasks->middleware(), Permission::TimelogRead->middleware()]);
    Route::delete('timelog/{id}', [TimelogController::class, 'destroy'])->name('timelog.destroy')->whereNumber('id')->middleware([Permission::TimelogsTimelogDestroy->middleware(), Permission::TimelogRead->middleware()]);
    Route::get('working/leave/create', [TimelogController::class, 'createWorkingLeave'])->name('timelog.createWorkingLeave')->middleware([Permission::TimelogsTimelogCreateWorkingLeave->middleware(), Permission::TimelogRead->middleware()]);
    Route::post('working/leave/store', [TimelogController::class, 'storeWorkingLeave'])->name('timelog.storeWorkingLeave')->middleware([Permission::TimelogsTimelogStoreWorkingLeave->middleware(), Permission::TimelogRead->middleware()]);
    Route::post('fetch/requested-by', [TimelogController::class, 'fetchRequestedBy'])->name('timelog.fetchRequestedBy')->middleware([Permission::TimelogsTimelogFetchRequestedBy->middleware(), Permission::TimelogRead->middleware()]);
    Route::get('admin/timelog/create', [AdminTimelogController::class, 'create'])->name('admin.timelog.create')->middleware(Permission::TimelogsAdminTimelogCreate->middleware());
    Route::post('admin/timelog/store', [AdminTimelogController::class, 'store'])->name('admin.timelog.store')->middleware(Permission::TimelogsAdminTimelogStore->middleware());
    Route::get('admin/timelog/{id}/edit', [AdminTimelogController::class, 'edit'])->name('admin.timelog.edit')->whereNumber('id')->middleware(Permission::TimelogsAdminTimelogEdit->middleware());
    Route::patch('admin/timelog/{id}', [AdminTimelogController::class, 'update'])->name('admin.timelog.update')->whereNumber('id')->middleware(Permission::TimelogsAdminTimelogUpdate->middleware());
    Route::get('admin/timelog-request/{id}/edit', [AdminTimelogController::class, 'editRequest'])->name('admin.timelog.editRequest')->whereNumber('id')->middleware(Permission::TimelogsAdminTimelogEditRequest->middleware());
    Route::patch('admin/timelog-request/{id}', [AdminTimelogController::class, 'updateRequest'])->name('admin.timelog.updateRequest')->whereNumber('id')->middleware(Permission::TimelogsAdminTimelogUpdateRequest->middleware());
    Route::post('admin/timelog/fetch-tasks', [AdminTimelogController::class, 'fetchTasks'])->name('admin.timelog.fetchTasks')->middleware(Permission::TimelogsAdminTimelogFetchTasks->middleware());
    Route::post('admin/timelog/fetch-employee-projects', [AdminTimelogController::class, 'fetchProjectEmployees'])->name('admin.timelog.fetchProjectEmployees')->middleware(Permission::TimelogsAdminTimelogFetchProjectEmployees->middleware());
    Route::post('admin/timelog/filter', [AdminTimelogController::class, 'filterLogs'])->name('admin.timelog.filterLogs')->middleware(Permission::TimelogsAdminTimelogFilterLogs->middleware());
    Route::post('admin/timelog/filter/daily', [AdminTimelogController::class, 'filterDailyLogs'])->name('admin.timelog.filterDailyLogs')->middleware(Permission::TimelogsAdminTimelogFilterDailyLogs->middleware());
    Route::post('admin/timelog/export', [AdminTimelogController::class, 'exportTimelog'])->name('admin.timelog.export')->middleware(Permission::TimelogsAdminTimelogExport->middleware());
    Route::get('admin/timelog/requestLogs', [AdminTimelogController::class, 'requestLogs'])->name('admin.timelog.viewRequestLogs')->middleware(Permission::TimelogsAdminTimelogViewRequestLogs->middleware());
    Route::get('admin/timelog', [AdminTimelogController::class, 'index'])->name('admin.timelog.index')->middleware(Permission::TimelogsAdminTimelogIndex->middleware());
    Route::get('admin/timelog/logs', [AdminTimelogController::class, 'viewTimeLog'])->name('admin.timelog.viewLog')->middleware(Permission::TimelogsAdminTimelogViewLog->middleware());
    Route::delete('admin/timelog/{id}', [AdminTimelogController::class, 'destroy'])->name('admin.timelog.destroy')->whereNumber('id')->middleware(Permission::TimelogsAdminTimelogDestroy->middleware());
});
