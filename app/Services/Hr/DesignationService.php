<?php

namespace App\Services\Hr;

use App\Http\Requests\DesignationRequest;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Dropdown;
use App\Models\Employee;
use App\Models\SubDepartment;
use App\Support\ApiPayload;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DesignationService
{
    public function index()
    {
        if (auth()->user()->hasPermissionTo('designation.read')) {
            $designations = Designation::with(['order:id,value', 'department:id,name', 'subDepartment:id,name'])->latest('status')->latest('department_id')->oldest('level')->get();
            $departments = Department::where('status', 1)->get();
            $orders = Dropdown::where('key', 'designation_order')->where('status', 1)->select(['id', 'value'])->get();

            return compact('designations', 'departments', 'orders');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access.');
        }
    }

    public function create()
    {
        if (auth()->user()->hasPermissionTo('designation.create')) {
            $departments = Department::where('status', 1)->get();
            $orders = Dropdown::where('key', 'designation_order')->where('status', 1)->select(['id', 'value'])->get();

            return compact('departments', 'orders');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access.');
        }
    }

    public function store(DesignationRequest $request)
    {
        if (auth()->user()->hasPermissionTo('designation.create')) {
            $designation = new Designation;
            $designation->name = $request->name;
            $designation->department_id = $request->department_id;
            $designation->sub_department_id = $request->sub_department_id;
            $designation->level = $request->level;
            $designation->threshold_high_salary = $request->threshold_high_salary;
            $designation->threshold_low_salary = $request->threshold_low_salary;
            $designation->order_id = $request->order_id;
            $designation->range_start = $request->range_start;
            $designation->range_end = $request->range_end;
            $designation->save();
            $designation->load(['order:id,value', 'department:id,name', 'subDepartment:id,name']);

            return response()->json(['message' => 'Designation added successfully.', 'designation' => $designation], 201);
        } else {
            return response()->json(['message' => 'Unauthorised action'], 403);
        }
    }

    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('designation.update')) {
            $designation = Designation::where('id', $id)->first();
            $departments = Department::where('status', 1)->get();
            $orders = Dropdown::where('key', 'designation_order')->where('status', 1)->select(['id', 'value'])->get();

            return compact('designation', 'departments', 'orders');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access.');
        }
    }

    public function update(DesignationRequest $request, $id)
    {
        if (auth()->user()->hasPermissionTo('designation.update')) {
            /** @var ?Designation $designation */
            $designation = Designation::where('id', $id)->first();
            if ($designation) {
                $designation->department_id = $request->department_id;
                $designation->sub_department_id = $request->sub_department_id;

                if ($designation->isDirty(['department_id', 'sub_department_id'])) {
                    $assignments = Employee::withTrashed()->where('designation_id', $designation->id);
                    if ((clone $assignments)->where('department_id', '!=', $designation->department_id)->exists()) {
                        throw ValidationException::withMessages(['department_id' => 'This designation is assigned to employees in a different department.']);
                    }
                    if ($designation->sub_department_id !== null && $assignments->where('sub_department_id', '!=', $designation->sub_department_id)->exists()) {
                        throw ValidationException::withMessages(['sub_department_id' => 'This designation is assigned to employees in a different sub-department.']);
                    }
                }

                $designation->name = $request->name;
                $designation->level = $request->level;
                $designation->threshold_high_salary = $request->threshold_high_salary;
                $designation->threshold_low_salary = $request->threshold_low_salary;
                $designation->order_id = $request->order_id;
                $designation->range_start = $request->range_start;
                $designation->range_end = $request->range_end;
                $designation->save();
                $designation->load(['order:id,value', 'department:id,name', 'subDepartment:id,name']);

                return response()->json(['message' => 'Designation updated successfully.', 'designation' => $designation]);
            } else {
                return response()->json(['message' => 'Record not found.'], 404);
            }
        } else {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }
    }

    public function toggleStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('designation.update')) {
            $designation = Designation::where('id', $request->id)->first();
            if ($designation) {
                $designation->status = $request->status;
                if ($designation->update()) {
                    return response()->json(['success' => 'Status changed successfully.']);
                } else {
                    return response()->json(['error' => 'An error occurred. Please try again.']);
                }
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return response()->json(['error' => 'Unauthorised Access.']);
        }
    }

    public function getSubDepartments(Request $request)
    {
        /** @var bool $invalidDepartment */
        $invalidDepartment = Department::where('id', $request->department_id)->where('status', 1)->doesntExist();
        if ($invalidDepartment) {
            return response()->json(['message' => 'Department does not exist, please check.'], 422);
        }
        $subDepartments = SubDepartment::where('department_id', $request->department_id)->where('status', 1)->select('id', 'name')->get();

        return response()->json(['subDepartments' => $subDepartments]);
    }
}
