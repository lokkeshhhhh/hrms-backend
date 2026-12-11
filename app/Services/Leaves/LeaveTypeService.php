<?php

namespace App\Services\Leaves;

use App\Http\Requests\LeaveTypeRequest;
use App\Models\LeaveType;
use App\Support\ApiPayload;
use Illuminate\Http\Request;

class LeaveTypeService
{
    public function index()
    {
        if (auth()->user()->hasPermissionTo('leave_type.read')) {
            $leaveTypes = LeaveType::orderBy('name', 'asc')->get();

            return compact('leaveTypes');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function create()
    {
        if (auth()->user()->hasPermissionTo('leave_type.create')) {
            return [];
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function store(LeaveTypeRequest $request)
    {
        if (auth()->user()->hasPermissionTo('leave_type.create')) {
            $leaveType = new LeaveType(['name' => $request->name, 'is_admin_only' => $request->is_admin_only ?? 0, 'employee_monthly_quota' => $request->employee_monthly_quota, 'intern_monthly_quota' => $request->intern_monthly_quota, 'contract_hiree_monthly_quota' => $request->contract_hiree_monthly_quota]);
            if ($leaveType->save()) {
                return ApiPayload::result('message', 'Leave Type Added Successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('leave_type.update')) {
            $leaveType = LeaveType::where('id', $id)->first();

            return compact('leaveType');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function update(LeaveTypeRequest $request, $id)
    {
        if (auth()->user()->hasPermissionTo('leave_type.update')) {
            $leaveType = LeaveType::where('id', $id)->first();
            if ($leaveType) {
                $leaveType->name = $request->name;
                $leaveType->is_admin_only = $request->is_admin_only ?? 0;
                $leaveType->employee_monthly_quota = $request->employee_monthly_quota;
                $leaveType->intern_monthly_quota = $request->intern_monthly_quota;
                $leaveType->contract_hiree_monthly_quota = $request->contract_hiree_monthly_quota;
                if ($leaveType->save()) {
                    return ApiPayload::result('message', 'Leave Type Updated Successfully');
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
        if (auth()->user()->hasPermissionTo('leave_type.update')) {
            $leaveType = LeaveType::find($request->id)->update(['status' => $request->status]);

            return response()->json(['success' => 'Status changed successfully.']);
        } else {
            return response()->json(['error', 'Unauthorised Access']);
        }
    }
}
