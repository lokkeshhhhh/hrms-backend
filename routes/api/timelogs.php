<?php

use App\Http\Controllers\Api\Timelogs\AdminTimelogController;
use App\Http\Controllers\Api\Timelogs\TimelogController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
    Route::post('timelog/changeStatus', [AdminTimelogController::class, 'changeStatus'])->name('timelog.changeStatus')->middleware('permission:timelogs.timelog.change_status');
    Route::post('timelog/fetch-timelog-records', [AdminTimelogController::class, 'fetchTimelogRecords'])->name('timelog.fetchTimelogRecords')->middleware('permission:timelogs.timelog.fetch_timelog_records');
    Route::post('timelog/change-request-status', [AdminTimelogController::class, 'changeRequestStatus'])->name('timelog.changeRequestStatus')->middleware('permission:timelogs.timelog.change_request_status');
    Route::get('timelog', [TimelogController::class, 'index'])->name('timelog.index')->middleware(['permission:timelogs.timelog.index', 'permission:timelog_read']);
    Route::get('timelog/create', [TimelogController::class, 'create'])->name('timelog.create')->middleware(['permission:timelogs.timelog.create', 'permission:timelog_read']);
    Route::post('timelog/store', [TimelogController::class, 'store'])->name('timelog.store')->middleware(['permission:timelogs.timelog.store', 'permission:timelog_read']);
    Route::get('resubmit-timelog/{id}/edit', [TimelogController::class, 'resubmitEdit'])->name('timelog.resubmitEdit')->whereNumber('id')->middleware(['permission:timelogs.timelog.resubmit_edit', 'permission:timelog_read']);
    Route::patch('resubmit-timelog/{id}', [TimelogController::class, 'resubmitUpdate'])->name('timelog.resubmitUpdate')->whereNumber('id')->middleware(['permission:timelogs.timelog.resubmit_update', 'permission:timelog_read']);
    Route::get('timelog/{id}/edit', [TimelogController::class, 'edit'])->name('timelog.edit')->whereNumber('id')->middleware(['permission:timelogs.timelog.edit', 'permission:timelog_read']);
    Route::patch('timelog/{id}', [TimelogController::class, 'update'])->name('timelog.update')->whereNumber('id')->middleware(['permission:timelogs.timelog.update', 'permission:timelog_read']);
    Route::post('timelog/fetch-tasks', [TimelogController::class, 'fetchTasks'])->name('timelog.fetchTasks')->middleware(['permission:timelogs.timelog.fetch_tasks', 'permission:timelog_read']);
    Route::delete('timelog/{id}', [TimelogController::class, 'destroy'])->name('timelog.destroy')->whereNumber('id')->middleware(['permission:timelogs.timelog.destroy', 'permission:timelog_read']);
    Route::get('working/leave/create', [TimelogController::class, 'createWorkingLeave'])->name('timelog.createWorkingLeave')->middleware(['permission:timelogs.timelog.create_working_leave', 'permission:timelog_read']);
    Route::post('working/leave/store', [TimelogController::class, 'storeWorkingLeave'])->name('timelog.storeWorkingLeave')->middleware(['permission:timelogs.timelog.store_working_leave', 'permission:timelog_read']);
    Route::post('fetch/requested-by', [TimelogController::class, 'fetchRequestedBy'])->name('timelog.fetchRequestedBy')->middleware(['permission:timelogs.timelog.fetch_requested_by', 'permission:timelog_read']);
    Route::get('admin/timelog/create', [AdminTimelogController::class, 'create'])->name('admin.timelog.create')->middleware('permission:timelogs.admin.timelog.create');
    Route::post('admin/timelog/store', [AdminTimelogController::class, 'store'])->name('admin.timelog.store')->middleware('permission:timelogs.admin.timelog.store');
    Route::get('admin/timelog/{id}/edit', [AdminTimelogController::class, 'edit'])->name('admin.timelog.edit')->whereNumber('id')->middleware('permission:timelogs.admin.timelog.edit');
    Route::patch('admin/timelog/{id}', [AdminTimelogController::class, 'update'])->name('admin.timelog.update')->whereNumber('id')->middleware('permission:timelogs.admin.timelog.update');
    Route::get('admin/timelog-request/{id}/edit', [AdminTimelogController::class, 'editRequest'])->name('admin.timelog.editRequest')->whereNumber('id')->middleware('permission:timelogs.admin.timelog.edit_request');
    Route::patch('admin/timelog-request/{id}', [AdminTimelogController::class, 'updateRequest'])->name('admin.timelog.updateRequest')->whereNumber('id')->middleware('permission:timelogs.admin.timelog.update_request');
    Route::post('admin/timelog/fetch-tasks', [AdminTimelogController::class, 'fetchTasks'])->name('admin.timelog.fetchTasks')->middleware('permission:timelogs.admin.timelog.fetch_tasks');
    Route::post('admin/timelog/fetch-employee-projects', [AdminTimelogController::class, 'fetchProjectEmployees'])->name('admin.timelog.fetchProjectEmployees')->middleware('permission:timelogs.admin.timelog.fetch_project_employees');
    Route::post('admin/timelog/filter', [AdminTimelogController::class, 'filterLogs'])->name('admin.timelog.filterLogs')->middleware('permission:timelogs.admin.timelog.filter_logs');
    Route::post('admin/timelog/filter/daily', [AdminTimelogController::class, 'filterDailyLogs'])->name('admin.timelog.filterDailyLogs')->middleware('permission:timelogs.admin.timelog.filter_daily_logs');
    Route::post('admin/timelog/export', [AdminTimelogController::class, 'exportTimelog'])->name('admin.timelog.export')->middleware('permission:timelogs.admin.timelog.export');
    Route::get('admin/timelog/requestLogs', [AdminTimelogController::class, 'requestLogs'])->name('admin.timelog.viewRequestLogs')->middleware('permission:timelogs.admin.timelog.view_request_logs');
    Route::get('admin/timelog', [AdminTimelogController::class, 'index'])->name('admin.timelog.index')->middleware('permission:timelogs.admin.timelog.index');
    Route::get('admin/timelog/logs', [AdminTimelogController::class, 'viewTimeLog'])->name('admin.timelog.viewLog')->middleware('permission:timelogs.admin.timelog.view_log');
    Route::delete('admin/timelog/{id}', [AdminTimelogController::class, 'destroy'])->name('admin.timelog.destroy')->whereNumber('id')->middleware('permission:timelogs.admin.timelog.destroy');
});
