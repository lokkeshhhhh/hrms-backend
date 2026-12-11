<?php

namespace App\Services\Hr;

use App\Models\AssignedBadge;
use App\Models\Badge;
use App\Models\Employee;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AssignedBadgeService
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('assigned_badge_read')) {
            $todaysDate = Carbon::now()->format('Y-m-d');
            $assignedBadges = AssignedBadge::orderBy('created_at', 'desc')->get();

            return compact('assignedBadges', 'todaysDate');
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
        if (auth()->user()->hasPermissionTo('assigned_badge_create')) {
            $employees = Employee::where('status', 1)->where('is_hidden', 0)->orderBy('fname', 'asc')->get();
            $badges = Badge::where('status', 1)->get();

            return compact('employees', 'badges');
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
        if (auth()->user()->hasPermissionTo('assigned_badge_create')) {
            $badge = Badge::where('id', $request->badge_id)->first();
            $employees = $request->employees;
            foreach ($employees as $employee) {
                $assignBadge = new AssignedBadge;
                $assignBadge->employee_id = $employee;
                $assignBadge->badge_id = $request->badge_id;
                $assignBadge->start_date = $request->start_date;
                $endDate = date('Y/m/d', strtotime($request->start_date.' + '.$badge->validity.'days'));
                $assignBadge->end_date = $endDate;
                $assignBadge->save();
            }
            if ($assignBadge->save()) {
                return ApiPayload::result('message', 'Badge Assigned Successfully');
            } else {
                return ApiPayload::result('message', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  AssignedBadge  $assignedBadge
     * @return Response
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('assigned_badge_update')) {
            $assignedBadge = AssignedBadge::where('id', $id)->first();
            $employees = Employee::where('status', 1)->where('is_hidden', 0)->orderBy('fname', 'asc')->get();
            $badges = Badge::where('status', 1)->get();

            return compact('employees', 'badges', 'assignedBadge');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  AssignedBadge  $assignedBadge
     * @return Response
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('assigned_badge_update')) {
            $assignedBadge = AssignedBadge::where('id', $id)->first();
            if ($assignedBadge) {
                $assignedBadge->employee_id = $request->employee_id;
                $assignedBadge->badge_id = $request->badge_id;
                $assignedBadge->start_date = $request->start_date;
                $assignedBadge->end_date = $request->end_date;
                if ($assignedBadge->save()) {
                    return ApiPayload::result('message', 'Badge Assigned Successfully');
                } else {
                    return ApiPayload::result('message', 'An error occurred. Please try again.');
                }
            } else {
                return ApiPayload::result('message', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  AssignedBadge  $assignedBadge
     * @return Response
     */
    public function destroy($id)
    {
        if (auth()->user()->hasPermissionTo('assigned_badge_delete')) {
            $assignedBadge = AssignedBadge::where('id', $id)->first();
            if ($assignedBadge->delete()) {
                return ApiPayload::result('message', 'Badge Deleted Successfully');
            } else {
                return ApiPayload::result('message', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function revoke($id)
    {
        if (auth()->user()->hasPermissionTo('assigned_badge_update')) {
            $assignedBadge = AssignedBadge::where('id', $id)->first();
            $assignedBadge->is_revoked = 1;
            if ($assignedBadge->save()) {
                return ApiPayload::result('message', 'Badge Revoked Successfully');
            } else {
                return ApiPayload::result('message', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }
}
