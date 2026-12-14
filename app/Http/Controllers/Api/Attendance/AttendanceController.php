<?php

namespace App\Http\Controllers\Api\Attendance;

use App\Actions\ReconcileAbsentEmployees;
use App\Http\Controllers\Api\ApiController;
use App\Services\Attendance\AttendanceService;
use Illuminate\Http\Request;

final class AttendanceController extends ApiController
{
    public function __construct(private readonly AttendanceService $service) {}

    /**
     * Builds the attendance listing and supplies the date, employee, and employment filters.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Records attendance and updates related attendance logs and leave data.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Corrects an attendance entry and updates the associated daily records.
     */
    public function update(Request $request)
    {
        return $this->respond($this->service->update($request));
    }

    /**
     * Loads the employee's underlying attendance log for the selected date.
     */
    public function viewAttendanceLog()
    {
        return $this->respond($this->service->viewAttendanceLog());
    }

    /**
     * Finds attendance records that require review for a discrepancy.
     */
    public function attendanceDiscrepancy(Request $request)
    {
        return $this->respond($this->service->attendanceDiscrepancy($request));
    }

    /**
     * Updates the review status of a flagged attendance record.
     */
    public function changeStatus(Request $request)
    {
        return $this->respond($this->service->changeStatus($request));
    }

    /**
     * Returns attendance matching the supplied employee and date filters.
     */
    public function filterAttendance(Request $request)
    {
        return $this->respond($this->service->filterAttendance($request));
    }

    /**
     * Builds the daily attendance detail report.
     */
    public function attendanceDetails(Request $request)
    {
        return $this->respond($this->service->attendanceDetails($request));
    }

    /**
     * Builds the attendance report from employee records in the requested date range.
     */
    public function report(Request $request)
    {
        return $this->respond($this->service->report($request));
    }

    /**
     * Applies attendance report filters to the employee and date selection.
     */
    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }

    /**
     * Filters the daily attendance details for the supplied criteria.
     */
    public function filterAttendanceDetails(Request $request)
    {
        return $this->respond($this->service->filterAttendanceDetails($request));
    }

    /**
     * Reconciles an attendance log when the employee is treated as absent.
     */
    public function reconcileAbsentAttendanceLog(Request $request, ReconcileAbsentEmployees $reconcileAbsentEmployees)
    {
        return $this->respond($this->service->reconcileAbsentAttendanceLog($request, $reconcileAbsentEmployees));
    }

    /**
     * Keeps the attendance log aligned with the corrected attendance record.
     */
    public function reconcileAttendanceLog(Request $request)
    {
        return $this->respond($this->service->reconcileAttendanceLog($request));
    }

    /**
     * Returns the recorded remarks for the selected attendance log.
     */
    public function attendanceLogRemarksHistory(Request $request)
    {
        return $this->respond($this->service->attendanceLogRemarksHistory($request));
    }
}
