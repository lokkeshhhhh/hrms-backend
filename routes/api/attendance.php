<?php

use App\Enums\Permission;
use App\Http\Controllers\Api\Attendance\AttendanceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
    Route::post('attendance/detail/filter', [AttendanceController::class, 'filterAttendanceDetails'])->name('filterAttendanceDetails')->middleware(Permission::AttendanceFilterAttendanceDetails->middleware());
    Route::post('attendance/change-status', [AttendanceController::class, 'changeStatus'])->name('attendance.changeStatus')->middleware(Permission::AttendanceChangeStatus->middleware());
    Route::post('attendance/attendance-details', [AttendanceController::class, 'attendanceDetails'])->name('attendance.attendanceDetails')->middleware(Permission::AttendanceAttendanceDetails->middleware());
    Route::post('attendance/filter-data', [AttendanceController::class, 'filterAttendance'])->name('attendance.filterAttendance')->middleware(Permission::AttendanceFilterAttendance->middleware());
    Route::get('attendance/report', [AttendanceController::class, 'report'])->name('attendance.report')->middleware(Permission::AttendanceAttendanceReport->middleware());
    Route::post('attendance/report/filter', [AttendanceController::class, 'filter'])->name('attendanceReport.filter')->middleware(Permission::AttendanceAttendanceReportFilter->middleware());
    Route::post('attendance/reconcile/absents', [AttendanceController::class, 'reconcileAbsentAttendanceLog'])->name('attendance.reconcileAbsentAttendanceLog')->middleware(Permission::AttendanceReconcileAbsentAttendanceLog->middleware());
    Route::post('attendance/reconcile/log', [AttendanceController::class, 'reconcileAttendanceLog'])->name('attendance.reconcileAttendanceLog')->middleware(Permission::AttendanceReconcileAttendanceLog->middleware());
    Route::post('attendance/log/remarks/history', [AttendanceController::class, 'attendanceLogRemarksHistory'])->name('attendance.attendanceLogRemarksHistory')->middleware(Permission::AttendanceAttendanceLogRemarksHistory->middleware());
    Route::post('attendance/store', [AttendanceController::class, 'store'])->name('attendance.store')->middleware(Permission::AttendanceStore->middleware());
    Route::post('attendance/update', [AttendanceController::class, 'update'])->name('attendance.update')->middleware(Permission::AttendanceAttendanceUpdate->middleware());
    Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index')->middleware(Permission::AttendanceIndex->middleware());
    Route::get('attendance/archived-employees', [AttendanceController::class, 'index'])->name('attendance.archivedEmployees')->middleware(Permission::AttendanceArchivedEmployees->middleware());
    Route::get('attendance/logs', [AttendanceController::class, 'viewAttendanceLog'])->name('attendance.viewLog')->middleware(Permission::AttendanceViewLog->middleware());
    Route::get('attendance/logs/archived-employees', [AttendanceController::class, 'viewAttendanceLog'])->name('attendance.logsArchivedEmployees')->middleware(Permission::AttendanceLogsArchivedEmployees->middleware());
    Route::post('attendance/logs/discrepancy', [AttendanceController::class, 'attendanceDiscrepancy'])->name('attendance.discrepancy')->middleware(Permission::AttendanceDiscrepancy->middleware());
});
