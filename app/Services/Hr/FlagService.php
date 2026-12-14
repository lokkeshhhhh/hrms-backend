<?php

namespace App\Services\Hr;

use App\Events\ActivityLog;
use App\Models\Dropdown;
use App\Models\Employee;
use App\Models\Flag;
use App\Models\Project;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FlagService
{
    /**
     * Lists employee flags with project, date, employee, and flag-type filters.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('flag_read')) {
            $flagNames = Dropdown::where('key', 'flag')->where('status', '1')->get();
            $projects = Project::where('status', 1)->orderBy('name', 'asc')->get();
            $employees = Employee::working()->orderBy('fname', 'asc')->get();
            $start = Carbon::now()->startOfMonth()->format('Y-m-d');
            $end = Carbon::now()->format('Y-m-d');
            $role = auth()->user()->roles->first()->name;
            $flags = Flag::whereBetween('date', [$start, $end])->get();

            return compact('flags', 'role', 'projects', 'start', 'end', 'employees', 'flagNames');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads employees, projects, and flag names for a new employee flag.
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('flag_create')) {
            $flagNames = Dropdown::where('key', 'flag')->where('status', '1')->get();
            $projects = Project::where('status', 1)->orderBy('name', 'asc')->get();
            $employees = Employee::working()->orderBy('fname', 'asc')->get();

            return compact('employees', 'projects', 'flagNames');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Records a flag against an employee.
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('flag_create')) {
            foreach ($request->users as $key => $user) {
                $flag = new Flag;
                $flag->user_id = $user;
                $flag->date = $request->date;
                $flag->project_id = $request->project_id;
                $flag->flag_id = $request->flag_id;
                $flag->reason_id = $request->reason_id;
                $flag->remarks = $request->remarks;
                $flag->assigned_by = auth()->user()->id;
                $flag->save();
                if ($request->flag_id == config('variable.red_flag_id')) {
                    $activity = ['message' => 'Flag: A Red flag has been assigned to you.', 'type' => 'danger', 'sender_id' => auth()->user()->id, 'receiver_id' => $user];
                } elseif ($request->flag_id == config('variable.yellow_flag_id')) {
                    $activity = ['message' => 'Flag: A Yellow flag has been assigned to you.', 'type' => 'warning', 'sender_id' => auth()->user()->id, 'receiver_id' => $user];
                } else {
                    $activity = ['message' => 'Flag: A Green flag has been assigned to you.', 'type' => 'success', 'sender_id' => auth()->user()->id, 'receiver_id' => $user];
                }
                ActivityLog::dispatch($activity);
                // $this->sendAssignmentMail($flag->id);
            }
            if ($flag->save()) {
                return ApiPayload::result('message', 'Flag assigned successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads the flag and the employees, projects, flag names, and reasons selectable on the edit form.
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('flag_update')) {
            $flag = Flag::where('id', $id)->first();
            $projects = Project::where('status', 1)->orderBy('name', 'asc')->get();
            $employees = Employee::working()->orderBy('fname', 'asc')->get();
            $flagNames = Dropdown::where('key', 'flag')->where('status', '1')->get();
            $reasons = Dropdown::where('key', 'reason')->where('key_sub', $flag->flag_id)->get();

            return compact('employees', 'projects', 'flagNames', 'flag', 'reasons');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Saves changes to the selected employee flag.
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('flag_update')) {
            $flag = Flag::where('id', $id)->first();
            if ($flag) {
                $flag->user_id = $request->user_id;
                $flag->date = $request->date;
                $flag->project_id = $request->project_id;
                $flag->flag_id = $request->flag_id;
                $flag->reason_id = $request->reason_id;
                $flag->remarks = $request->remarks;
                if ($flag->update()) {
                    // $this->sendAssignmentMail($flag->id);
                    return ApiPayload::result('message', 'Flag assigned successfully');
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
     * Removes the selected employee flag.
     */
    public function destroy($id)
    {
        if (auth()->user()->hasPermissionTo('flag_delete')) {
            $flag = Flag::where('id', $id)->first();
            if ($flag->delete()) {
                return ApiPayload::result('message', 'Flag deleted successfully');
            } else {
                return ApiPayload::result('message', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns the recorded history for an employee flag.
     */
    public function logs(Request $request)
    {
        if (auth()->user()->hasPermissionTo('flag_log')) {
            if ($request->start_date) {
                $start = $request->start_date;
                $end = $request->end_date;
            } else {
                $start = Carbon::now()->startOfMonth()->format('Y-m-d');
                $end = Carbon::now()->format('Y-m-d');
            }
            $allFlags = Flag::whereBetween('date', [$start, $end])->get()->groupBy('user_id', 'asc');
            $allFlagNames = Dropdown::where('key', 'flag')->where('status', '1')->orderBy('value', 'asc')->get();
            $redFlag = config('variable.red_flag_id');
            $yellowFlag = config('variable.yellow_flag_id');
            $greenFlag = config('variable.green_flag_id');

            return compact('start', 'end', 'allFlags', 'allFlagNames', 'redFlag', 'yellowFlag', 'greenFlag');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Lists reasons associated with the selected flag type.
     */
    public function fetchReason(Request $request)
    {
        if ($request->id == config('variable.yellow_flag_id')) {
            $reasons = Dropdown::where('key', 'reason')->where('key_sub', config('variable.red_flag_id'))->get();
        } else {
            $reasons = Dropdown::where('key', 'reason')->where('key_sub', $request->id)->get();
        }

        return response()->json(['data' => $reasons], 200);
    }

    /**
     * Filters employee flags by the supplied reporting criteria.
     */
    public function filter(Request $request)
    {
        $projects = Project::where('status', 1)->orderBy('name', 'asc')->get();
        $employees = Employee::working()->orderBy('fname', 'asc')->get();
        $start = $request->start_date;
        $end = $request->end_date;
        $projectId = $request->project;
        $userId = $request->employee;
        if ($request->flag == 'null') {
            $flag = null;
        } else {
            $flag = $request->flag;
        }
        if ($userId != null && $projectId != null && $start != null && $end != null && $flag != null) {
            $flags = Flag::whereBetween('date', [$start, $end])->where('user_id', $userId)->where('project_id', $projectId)->where('flag_id', $flag)->get();
        } elseif ($projectId != null && $start != null && $end != null && $flag != null) {
            $flags = Flag::whereBetween('date', [$start, $end])->where('project_id', $projectId)->where('flag_id', $flag)->get();
        } elseif ($userId != null && $start != null && $end != null && $flag != null) {
            $flags = Flag::whereBetween('date', [$start, $end])->where('user_id', $userId)->where('flag_id', $flag)->get();
        } elseif ($projectId != null && $userId != null && $start != null && $end != null) {
            $flags = Flag::whereBetween('date', [$start, $end])->where('project_id', $projectId)->where('user_id', $userId)->get();
        } elseif ($projectId != null && $userId != null && $flag != null) {
            $flags = Flag::whereBetween('date', [$start, $end])->where('project_id', $projectId)->where('flag_id', $flag)->get();
        } elseif ($userId != null && $start != null && $end != null) {
            $flags = Flag::whereBetween('date', [$start, $end])->where('user_id', $userId)->get();
        } elseif ($start != null && $end != null && $flag != null) {
            $flags = Flag::whereBetween('date', [$start, $end])->where('flag_id', $flag)->get();
        } elseif ($start != null && $end != null) {
            $flags = Flag::whereBetween('date', [$start, $end])->get();
        } else {
            $start = Carbon::now()->startOfMonth()->format('Y-m-d');
            $end = Carbon::now()->format('Y-m-d');
            $flags = Flag::whereBetween('date', [$start, $end])->get();
        }
        $flagNames = Dropdown::where('key', 'flag')->where('status', '1')->get();

        return compact('employees', 'projects', 'start', 'end', 'projectId', 'userId', 'flag', 'flags', 'flagNames');
    }
}
