<?php

namespace App\Http\Controllers\Api\Attendance;

use App\Actions\ReconcileAbsentEmployees;
use App\Http\Controllers\Api\ApiController;
use App\Services\Attendance\AttendanceService;
use Illuminate\Http\Request;

final class AttendanceController extends ApiController
{
    public function __construct(private readonly AttendanceService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function update(Request $request)
    {
        return $this->respond($this->service->update($request));
    }

    public function viewAttendanceLog()
    {
        return $this->respond($this->service->viewAttendanceLog());
    }

    public function attendanceDiscrepancy(Request $request)
    {
        return $this->respond($this->service->attendanceDiscrepancy($request));
    }

    public function changeStatus(Request $request)
    {
        return $this->respond($this->service->changeStatus($request));
    }

    public function filterAttendance(Request $request)
    {
        return $this->respond($this->service->filterAttendance($request));
    }

    public function attendanceDetails(Request $request)
    {
        return $this->respond($this->service->attendanceDetails($request));
    }

    public function report(Request $request)
    {
        return $this->respond($this->service->report($request));
    }

    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }

    public function filterAttendanceDetails(Request $request)
    {
        return $this->respond($this->service->filterAttendanceDetails($request));
    }

    public function reconcileAbsentAttendanceLog(Request $request, ReconcileAbsentEmployees $reconcileAbsentEmployees)
    {
        return $this->respond($this->service->reconcileAbsentAttendanceLog($request, $reconcileAbsentEmployees));
    }

    public function reconcileAttendanceLog(Request $request)
    {
        return $this->respond($this->service->reconcileAttendanceLog($request));
    }

    public function attendanceLogRemarksHistory(Request $request)
    {
        return $this->respond($this->service->attendanceLogRemarksHistory($request));
    }
}
