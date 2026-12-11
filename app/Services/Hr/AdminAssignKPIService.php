<?php

namespace App\Services\Hr;

use App\Models\AssignKPI;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeKpiReport;
use App\Models\Flag;
use App\Models\KPI;
use App\Models\MissionEmployee;
use App\Support\ApiPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;

class AdminAssignKPIService
{
    public function index()
    {
        if (auth()->user()->hasPermissionTo('kpi_report_read')) {
            $departments = Department::where('status', 1)->orderBy('name', 'asc')->get();
            $roles = Role::whereNotIn('name', ['admin'])->get();
            $start = Carbon::now()->startOfMonth()->format('Y-m-d');
            $end = Carbon::now()->format('Y-m-d');
            $employees = Employee::where('status', 1)->where('is_hidden', 0)->orderBy('fname', 'asc')->get();
            $assignedKpis = [];
            foreach ($employees as $key => $employee) {
                if ($start != null && $end != null) {
                    $assignedKpis[] = AssignKPI::where('user_id', $employee->user_id)->whereDate('report_date', '>=', $start)->whereDate('report_date', '<=', $end)->orderBy('report_date', 'desc')->get();
                } else {
                    $start = Carbon::now()->subMonths(1);
                    $end = Carbon::now();
                    $assignedKpis[] = AssignKPI::where('user_id', $employee->user_id)->whereDate('report_date', '>=', $start)->whereDate('report_date', '<=', $end)->orderBy('report_date', 'desc')->get();
                }
            }

            return compact('assignedKpis', 'departments', 'roles', 'start', 'end');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function create()
    {
        if (auth()->user()->hasPermissionTo('kpi_report_create')) {
            $employees = Employee::where('status', 1)->where('is_hidden', 0)->orderBy('fname', 'asc')->get();

            return compact('employees');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('kpi_report_create')) {
            $totalSum = 0;
            $totalWeightage = 0;
            foreach ($request->kpi as $key => $data) {
                if (isset($request->value[$key])) {
                    $value = $request->value[$key];
                    if ($value) {
                        $kpi = KPI::where('id', $data)->first();
                        $totalWeightage += $kpi->weightage;
                        $totalSum += $kpi->weightage * $value;
                    }
                }
            }
            if ($totalWeightage > 0) {
                $averageRating = $totalSum / $totalWeightage;
            } else {
                $averageRating = 0;
            }
            $assignKpi = new AssignKPI;
            $assignKpi->assigned_by = auth()->user()->id;
            $assignKpi->user_id = $request->user_id;
            $assignKpi->report_date = $request->report_date;
            $assignKpi->remarks = $request->remarks;
            $assignKpi->average_rating = $averageRating;
            if ($assignKpi->save()) {
                foreach ($request->kpi as $key => $data) {
                    $employeeKpi = new EmployeeKpiReport;
                    $employeeKpi->assigned_kpi_id = $assignKpi->id;
                    $employeeKpi->kpi_id = $data;
                    $employeeKpi->user_id = $request->user_id;
                    $employeeKpi->value = $request->value[$key] ?? '0';
                    $employeeKpi->save();
                }
            }
            if ($employeeKpi->save()) {
                return ApiPayload::result('message', 'KPI assigned successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('kpi_report_update')) {
            $employees = Employee::where('status', 1)->where('is_hidden', 0)->orderBy('fname', 'asc')->get();
            $assignedKpis = AssignKPI::where('id', $id)->first();
            $employeeKpis = EmployeeKpiReport::where('assigned_kpi_id', $assignedKpis->id)->get();

            return compact('assignedKpis', 'employees', 'employeeKpis');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('kpi_report_update')) {
            $totalSum = 0;
            $totalWeightage = 0;
            foreach ($request->kpi as $key => $data) {
                if (isset($request->value[$key])) {
                    $value = $request->value[$key];
                    if ($value) {
                        $kpi = KPI::where('id', $data)->first();
                        $totalWeightage += $kpi->weightage;
                        $totalSum += $kpi->weightage * $value;
                    }
                }
            }
            $averageRating = $totalSum / $totalWeightage;
            $assignedKpis = AssignKPI::where('id', $id)->first();
            $assignedKpis->assigned_by = auth()->user()->id;
            $assignedKpis->user_id = $request->user_id;
            $assignedKpis->report_date = $request->report_date;
            $assignedKpis->remarks = $request->remarks;
            $assignedKpis->average_rating = $averageRating;
            if ($assignedKpis->update()) {
                EmployeeKpiReport::where('assigned_kpi_id', $assignedKpis->id)->delete();
                foreach ($request->kpi as $key => $data) {
                    $employeeKpi = new EmployeeKpiReport;
                    $employeeKpi->assigned_kpi_id = $assignedKpis->id;
                    $employeeKpi->kpi_id = $data;
                    $employeeKpi->user_id = $request->user_id;
                    $employeeKpi->value = $request->value[$key] ?? '0';
                    $employeeKpi->save();
                }
            }
            if ($employeeKpi->save()) {
                return ApiPayload::result('message', 'KPI assignment updated successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function delete($id)
    {
        if (auth()->user()->hasPermissionTo('kpi_report_delete')) {
            $assignedKpis = AssignKPI::where('id', $id)->first();
            if ($assignedKpis->delete()) {
                EmployeeKpiReport::where('assigned_kpi_id', $assignedKpis->id)->delete();

                return ApiPayload::result('message', 'Assigned KPI deleted successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function view($id)
    {
        if (auth()->user()->hasPermissionTo('kpi_report_read')) {
            $assignedKpi = AssignKPI::where('id', $id)->first();
            $start = Carbon::now()->startOfMonth()->format('Y-m-01');
            $employeeKpis = EmployeeKpiReport::where('assigned_kpi_id', $assignedKpi->id)->get();
            $flags = Flag::where('user_id', $assignedKpi->user_id)->whereBetween('created_at', [$start, $assignedKpi->report_date])->get();
            $missions = MissionEmployee::where('user_id', $assignedKpi->user_id)->whereBetween('created_at', [$start, $assignedKpi->report_date])->count();

            return compact('assignedKpi', 'employeeKpis', 'flags', 'missions');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function viewDetails($id)
    {
        if (auth()->user()->hasPermissionTo('kpi_report_read')) {
            $userId = auth()->user()->id;
            $assignedKpi = AssignKPI::where('id', $id)->first();
            $start = Carbon::now()->startOfMonth()->format('Y-m-01');
            $employeeKpis = EmployeeKpiReport::where('assigned_kpi_id', $assignedKpi->id)->get();
            $flags = Flag::where('user_id', $userId)->whereBetween('created_at', [$start, $assignedKpi->report_date])->get();
            $missions = MissionEmployee::where('user_id', $userId)->whereBetween('created_at', [$start, $assignedKpi->report_date])->count();

            return compact('assignedKpi', 'employeeKpis', 'flags', 'missions');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function fetchKpis(Request $request)
    {
        if (auth()->user()->hasPermissionTo('kpi_report_create')) {
            $employee = Employee::where('user_id', $request->id)->where('is_hidden', '0')->first();
            $kpis = KPI::where('department_id', $employee->department_id)->where('role_id', $employee->role_id)->get();

            return response()->json(['data' => $kpis], 200);
        } else {
            return response()->json(['error' => 'Unauthorised Access']);
        }
    }

    public function filterKpis(Request $request)
    {
        if (auth()->user()->hasPermissionTo('kpi_report_read')) {
            $departmentId = null;
            $roleId = null;
            if ($request->department_id) {
                $departmentId = $request->department_id;
            }
            if ($request->role_id) {
                $roleId = $request->role_id;
            }
            if ($request->start_date != null) {
                $start = Carbon::parse($request->start_date)->format('Y-m-d');
            } else {
                $start = null;
            }
            if ($request->end_date != null) {
                $end = Carbon::parse($request->end_date)->format('Y-m-d');
            } else {
                $end = null;
            }
            $departments = Department::where('status', 1)->get();
            $roles = Role::whereNotIn('name', ['admin'])->get();
            if ($departmentId != null && $roleId != null) {
                $employees = Employee::where('department_id', $departmentId)->where('role_id', $roleId)->where('status', '1')->where('is_hidden', '0')->orderBy('fname', 'asc')->get();
            } elseif ($departmentId != null) {
                $employees = Employee::where('department_id', $departmentId)->where('status', '1')->where('is_hidden', '0')->orderBy('fname', 'asc')->get();
            } elseif ($roleId != null) {
                $employees = Employee::where('role_id', $roleId)->where('status', '1')->where('is_hidden', '0')->orderBy('fname', 'asc')->get();
            } else {
                $employees = Employee::where('status', '1')->where('is_hidden', '0')->orderBy('fname', 'asc')->get();
            }
            $assignedKpis = [];
            foreach ($employees as $key => $employee) {
                if ($start != null && $end != null) {
                    $assignedKpis[] = AssignKPI::where('user_id', $employee->user_id)->whereDate('report_date', '>=', $start)->whereDate('report_date', '<=', $end)->orderBy('report_date', 'desc')->get();
                } else {
                    $start = Carbon::now()->subMonths(1);
                    $end = Carbon::now();
                    $assignedKpis[] = AssignKPI::where('user_id', $employee->user_id)->whereDate('report_date', '>=', $start)->whereDate('report_date', '<=', $end)->orderBy('report_date', 'desc')->get();
                }
            }
            $start = Carbon::parse($start)->toDateString();
            $end = Carbon::parse($end)->toDateString();

            return compact('assignedKpis', 'departments', 'roles', 'departmentId', 'roleId', 'start', 'end');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function fetchEmployees(Request $request)
    {
        $data = $request->validate([
            'department_id' => ['nullable', 'exists:departments,id'],
            'sub_department_id' => ['nullable', 'exists:sub_departments,id'],
        ]);

        return ['employees' => Employee::where('status', 1)->where('is_hidden', 0)
            ->when($data['department_id'] ?? null, fn ($query, $department) => $query->where('department_id', $department))
            ->when($data['sub_department_id'] ?? null, fn ($query, $department) => $query->where('sub_department_id', $department))
            ->orderBy('fname')->get()];
    }
}
