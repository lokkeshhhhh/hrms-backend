<?php

use App\Http\Controllers\Api\Attendance\AttendanceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
    Route::post('attendance/detail/filter', [AttendanceController::class, 'filterAttendanceDetails'])->name('filterAttendanceDetails')->middleware('permission:attendance.filter_attendance_details');
    Route::post('attendance/change-status', [AttendanceController::class, 'changeStatus'])->name('attendance.changeStatus')->middleware('permission:attendance.attendance.change_status');
    Route::post('attendance/attendance-details', [AttendanceController::class, 'attendanceDetails'])->name('attendance.attendanceDetails')->middleware('permission:attendance.attendance.attendance_details');
    Route::post('attendance/filter-data', [AttendanceController::class, 'filterAttendance'])->name('attendance.filterAttendance')->middleware('permission:attendance.attendance.filter_attendance');
    Route::get('attendance/report', [AttendanceController::class, 'report'])->name('attendance.report')->middleware('permission:attendance.attendance.report');
    Route::post('attendance/report/filter', [AttendanceController::class, 'filter'])->name('attendanceReport.filter')->middleware('permission:attendance.attendance_report.filter');
    Route::post('attendance/reconcile/absents', [AttendanceController::class, 'reconcileAbsentAttendanceLog'])->name('attendance.reconcileAbsentAttendanceLog')->middleware('permission:attendance.attendance.reconcile_absent_attendance_log');
    Route::post('attendance/reconcile/log', [AttendanceController::class, 'reconcileAttendanceLog'])->name('attendance.reconcileAttendanceLog')->middleware('permission:attendance.attendance.reconcile_attendance_log');
    Route::post('attendance/log/remarks/history', [AttendanceController::class, 'attendanceLogRemarksHistory'])->name('attendance.attendanceLogRemarksHistory')->middleware('permission:attendance.attendance.attendance_log_remarks_history');
    Route::post('attendance/store', [AttendanceController::class, 'store'])->name('attendance.store')->middleware('permission:attendance.attendance.store');
    Route::post('attendance/update', [AttendanceController::class, 'update'])->name('attendance.update')->middleware('permission:attendance.attendance.update');
    Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index')->middleware('permission:attendance.attendance.index');
    Route::get('attendance/archived-employees', [AttendanceController::class, 'index'])->name('attendance.archivedEmployees')->middleware('permission:attendance.attendance.archived_employees');
    Route::get('attendance/logs', [AttendanceController::class, 'viewAttendanceLog'])->name('attendance.viewLog')->middleware('permission:attendance.attendance.view_log');
    Route::get('attendance/logs/archived-employees', [AttendanceController::class, 'viewAttendanceLog'])->name('attendance.logsArchivedEmployees')->middleware('permission:attendance.attendance.logs_archived_employees');
    Route::post('attendance/logs/discrepancy', [AttendanceController::class, 'attendanceDiscrepancy'])->name('attendance.discrepancy')->middleware('permission:attendance.attendance.discrepancy');
});
