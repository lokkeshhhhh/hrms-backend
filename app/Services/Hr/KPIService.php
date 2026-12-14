<?php

namespace App\Services\Hr;

use App\Models\Department;
use App\Models\KPI;
use App\Models\Role;
use App\Models\SubDepartment;
use App\Support\ApiPayload;
use Illuminate\Http\Request;

class KPIService
{
    /**
     * Lists KPI definitions for the module overview.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('kpi_read')) {
            $kpis = KPI::all();

            return compact('kpis');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads departments and roles for a new KPI definition.
     */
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

    /**
     * Creates a KPI available for employee performance assignments.
     */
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

    /**
     * Loads the KPI with the department, sub-department, and role options used for assignments.
     */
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

    /**
     * Saves changes to the selected KPI definition.
     */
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

    /**
     * Removes the selected KPI definition.
     */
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

    /**
     * Lists sub-departments for the selected department in the KPI form.
     */
    public function fetchSubDepartments(Request $request)
    {
        $subDepartments = SubDepartment::where('department_id', $request->id)->get();

        return response()->json(['sub_department' => $subDepartments], 200);
    }
}
