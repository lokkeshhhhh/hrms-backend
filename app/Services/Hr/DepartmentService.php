<?php

namespace App\Services\Hr;

use App\Models\Department;
use App\Models\Designation;
use App\Models\JobVacancy;
use App\Models\Skill;
use App\Models\SubDepartment;
use App\Support\ApiPayload;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DepartmentService
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('department_read')) {
            $departments = Department::orderBy('name', 'asc')->get();

            return compact('departments');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('department_create')) {
            return [];
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('department_create')) {
            $request->validate(['name' => 'required|unique:departments,name', 'code' => 'required|unique:departments,code'], ['name.required' => 'Name is required', 'name.unique' => 'Name already exists', 'code.required' => 'Code is required', 'code.unique' => 'Code already exists']);
            $department = new Department;
            $department->name = $request->name;
            $department->code = strtoupper($request->code);
            if ($department->save()) {
                return ApiPayload::result('message', 'Department Added Successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Display the specified resource.
     *
     * @return Response
     */
    public function show(Department $department)
    {
        return ['department' => $department->load('subDepartments', 'designations')];
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  Department  $department
     * @return Response
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('department_update')) {
            $department = Department::where('id', $id)->first();

            return compact('department');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Department  $department
     * @return Response
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('department_update')) {
            $department = Department::where('id', $id)->first();
            if ($department) {
                $request->validate(['name' => 'required|unique:departments,name,'.$id, 'code' => 'required|unique:departments,code,'.$id], ['name.required' => 'Name is required', 'name.unique' => 'Name already exists', 'code.required' => 'Code is required', 'code.unique' => 'Code already exists']);
                $department->name = $request->name;
                $department->code = $request->code;
                if ($department->save()) {
                    return ApiPayload::result('message', 'Department Updated Successfully');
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

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy(Department $department)
    {
        //
    }

    public function toggleStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('department_update')) {
            $department = Department::where('id', $request->id)->first();
            if ($department) {
                $department->status = $request->status;
                if ($department->update()) {
                    return response()->json(['success' => 'Status changed successfully.']);
                }
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return response()->json(['error' => 'Unauthorised Access']);
        }
    }

    public function fetchDesignation(Request $request)
    {
        $department = Department::where('id', $request->id)->first();
        if ($department) {
            $designations = Designation::where('department_id', $request->id)->where('status', 1)->select('id', 'name')->get();
            $subDepartments = SubDepartment::where('department_id', $request->id)->where('status', 1)->select('id', 'name')->get();
            $skills = Skill::where('department', $request->id)->where('status', 1)->select('id', 'name')->get();
            $vacancies = JobVacancy::whereNull('closed_on')->withWhereHas('Job', function ($query) use ($request) {
                $query->where('department_id', $request->id)->select('id', 'title', 'designation_id');
            })->select('id', 'job_id')->get();

            return response()->json(compact('designations', 'subDepartments', 'skills', 'vacancies'), 200);
        } else {
            return response()->json(['error' => 'An error occurred. Please try again'], 400);
        }
    }
}
