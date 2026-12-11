<?php

namespace App\Services\Hr;

use App\Models\Department;
use App\Models\KPI;
use App\Models\SubDepartment;
use App\Support\ApiPayload;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class KPIService
{
    public function index()
    {
        if (auth()->user()->hasPermissionTo('kpi_read')) {
            $kpis = KPI::all();

            return compact('kpis');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function create()
    {
        if (auth()->user()->hasPermissionTo('kpi_create')) {
            $departments = Department::where('status', 1)->get();
            $roles = Role::whereNotIn('name', ['admin'])->get();

            return compact('departments', 'roles');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('kpi_create')) {
            $kpi = new KPI;
            $kpi->name = $request->name;
            $kpi->department_id = $request->department_id;
            $kpi->sub_department_id = $request->sub_department_id;
            $kpi->role_id = $request->role_id;
            $kpi->weightage = $request->weightage;
            if ($kpi->save()) {
                return ApiPayload::result('message', 'KPI created successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('kpi_update')) {
            $kpi = KPI::where('id', $id)->first();
            $departments = Department::where('status', 1)->get();
            $roles = Role::whereNotIn('name', ['admin'])->get();
            $subDepartments = SubDepartment::where('department_id', $kpi->department_id)->get();

            return compact('kpi', 'departments', 'roles', 'subDepartments');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('kpi_update')) {
            $kpi = KPI::where('id', $id)->first();
            $kpi->name = $request->name;
            $kpi->department_id = $request->department_id;
            $kpi->sub_department_id = $request->sub_department_id;
            $kpi->role_id = $request->role_id;
            $kpi->weightage = $request->weightage;
            if ($kpi->save()) {
                return ApiPayload::result('message', 'KPI updated successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function delete($id)
    {
        if (auth()->user()->hasPermissionTo('kpi_delete')) {
            $kpi = KPI::where('id', $id)->first();
            if ($kpi->delete()) {
                return ApiPayload::result('message', 'KPI deleted successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function fetchSubDepartments(Request $request)
    {
        $subDepartments = SubDepartment::where('department_id', $request->id)->get();

        return response()->json(['sub_department' => $subDepartments], 200);
    }
}
