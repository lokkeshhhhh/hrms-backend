<?php

namespace App\Services\Hr;

use App\Models\Department;
use App\Models\Employee;
use App\Models\SubDepartment;
use App\Support\ApiPayload;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SubDepartmentService
{
    public function index()
    {
        if (auth()->user()->hasPermissionTo('sub_department_read')) {
            $subDepartments = SubDepartment::orderBy('name', 'asc')->get();

            return compact('subDepartments');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function create()
    {
        if (auth()->user()->hasPermissionTo('sub_department_create')) {
            $departments = Department::where('status', '1')->get();

            return compact('departments');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('sub_department_create')) {
            $request->validate(['name' => 'required|unique:sub_departments,name', 'department_id' => 'required|exists:departments,id'], ['name.required' => 'Name field is required', 'name.unique' => 'Name already exists', 'department_id.required' => 'Department field is required', 'department_id.exists' => 'Invalid department']);
            $subDepartment = new SubDepartment;
            $subDepartment->department_id = $request->department_id;
            $subDepartment->name = $request->name;
            if ($subDepartment->save()) {
                return ApiPayload::result('message', 'Sub Department Added Successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('sub_department_update')) {
            $departments = Department::where('status', '1')->get();
            $subDepartment = SubDepartment::where('id', $id)->first();

            return compact('subDepartment', 'departments');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('sub_department_update')) {
            $request->validate(['name' => 'required|unique:sub_departments,name,'.$id, 'department_id' => 'required|exists:departments,id'], ['name.required' => 'Name field is required', 'name.unique' => 'Name already exists', 'department_id.required' => 'Department field is required', 'department_id.exists' => 'Invalid department']);
            $subDepartment = SubDepartment::where('id', $id)->first();
            if ($subDepartment) {
                $subDepartment->department_id = $request->department_id;
                if ($subDepartment->isDirty('department_id') && Employee::withTrashed()->where('sub_department_id', $subDepartment->id)->exists()) {
                    throw ValidationException::withMessages(['department_id' => 'Move employees out of this sub-department before changing its department.']);
                }

                $subDepartment->name = $request->name;
                if ($subDepartment->save()) {
                    return ApiPayload::result('message', 'Sub Department Updated Successfully');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function toggleStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('sub_department_update')) {
            $subDepartment = SubDepartment::find($request->id)->update(['status' => $request->status]);

            return response()->json(['success' => 'Status changed successfully.']);
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function view(int $id)
    {
        return ['subDepartment' => SubDepartment::findOrFail($id)];
    }
}
