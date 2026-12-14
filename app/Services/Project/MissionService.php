<?php

namespace App\Services\Project;

use App\Events\ActivityLog;
use App\Jobs\SendFlagEmail;
use App\Models\Dropdown;
use App\Models\Employee;
use App\Models\Flag;
use App\Models\Mission;
use App\Models\MissionEmployee;
use App\Models\Project;
use App\Models\ProjectEmployee;
use App\Models\Role;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MissionService
{
    /**
     * Lists missions and assignments with project, employee, and date filters.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('mission_read')) {
            $start = Carbon::now()->subMonthNoOverflow(1)->format('Y-m-d');
            $end = Carbon::now()->addMonthNoOverflow(1)->format('Y-m-d');
            $missionEmployees = MissionEmployee::all();
            $projects = Project::where('status', '1')->orderBy('name', 'asc')->get();
            $employees = Employee::working()->orderBy('fname', 'asc')->get();
            $missions = Mission::whereBetween('date', [$start, $end])->orderBy('date', 'desc')->get();

            return compact('missions', 'missionEmployees', 'projects', 'employees', 'start', 'end');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads projects, mission types, managers, and employees for a new mission.
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('mission_create')) {
            $role = Role::where('name', 'manager')->first();
            $todayDate = Carbon::now()->toDateString();
            $projects = Project::where('status', 1)->get();
            $missionTypes = Dropdown::where('key', 'mission_type')->get();
            $managers = Employee::withUserRole($role->id)->get();
            $employees = Employee::working()->get();

            return compact('projects', 'missionTypes', 'todayDate', 'managers', 'employees');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Creates a mission with its selected assignments.
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('mission_create')) {
            $mission = new Mission;
            $mission->project_id = $request->project_id;
            $mission->name = $request->name;
            $mission->date = $request->date;
            $mission->time = $request->time;
            $mission->mission_type_id = $request->mission_type_id;
            $mission->description = $request->description;
            $mission->leader_id = $request->leader_id;
            if ($mission->save()) {
                if ($mission->leader_id) {
                    $activity = ['message' => 'Mission: '.$mission->name.' has been assigned to you by '.auth()->user()->name.' as leader.', 'type' => 'create', 'sender_id' => auth()->user()->id, 'receiver_id' => $mission->leader_id];
                    ActivityLog::dispatch($activity);
                }
                foreach ($request->reviewers as $reviewer) {
                    $missionEmployee = new MissionEmployee;
                    $missionEmployee->mission_id = $mission->id;
                    $missionEmployee->user_id = $reviewer;
                    $missionEmployee->is_reviewer = 1;
                    $missionEmployee->save();
                    // Send Activity for mission assignment
                    $activity = ['message' => 'Mission: '.$mission->name.' has been assigned to you by '.auth()->user()->name.' as reviewer.', 'type' => 'create', 'sender_id' => auth()->user()->id, 'receiver_id' => $missionEmployee->user_id];
                    ActivityLog::dispatch($activity);
                }
                foreach ($request->lancers as $lancer) {
                    $missionEmployee = new MissionEmployee;
                    $missionEmployee->mission_id = $mission->id;
                    $missionEmployee->user_id = $lancer;
                    $missionEmployee->is_reviewer = 0;
                    $missionEmployee->save();
                    $activity = ['message' => 'Mission: '.$mission->name.' has been assigned to you by '.auth()->user()->name.'.', 'type' => 'create', 'sender_id' => auth()->user()->id, 'receiver_id' => $missionEmployee->user_id];
                    ActivityLog::dispatch($activity);
                }
                if ($missionEmployee->save()) {
                    return ApiPayload::result('message', 'Mission created successfully.');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again');
                }
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads the mission, current assignments, and candidate employees for updates.
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('mission_update')) {
            $role = Role::where('name', 'manager')->first();
            $mission = Mission::where('id', $id)->first();
            $missionEmployees = MissionEmployee::where('mission_id', $id)->get();
            $projects = Project::where('status', 1)->get();
            $missionTypes = Dropdown::where('key', 'mission_type')->get();
            $managers = Employee::withUserRole($role->id)->get();
            $employees = Employee::working()->get();
            $projectEmployees = ProjectEmployee::where('project_id', $mission->project_id)->get();

            return compact('mission', 'projects', 'missionTypes', 'managers', 'missionEmployees', 'projectEmployees', 'employees');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Updates the mission and reconciles its employee assignments.
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('mission_update')) {
            $mission = Mission::where('id', $id)->first();
            if ($mission) {
                $mission->project_id = $request->project_id;
                $mission->name = $request->name;
                $mission->date = $request->date;
                $mission->time = $request->time;
                $mission->mission_type_id = $request->mission_type_id;
                $mission->description = $request->description;
                $mission->leader_id = $request->leader_id;
                if ($mission->update()) {
                    if ($mission->leader_id) {
                        $activity = ['message' => 'Mission: '.$mission->name.' has been updated and assigned to you by '.auth()->user()->name.' as leader.', 'type' => 'update', 'sender_id' => auth()->user()->id, 'receiver_id' => $mission->leader_id];
                        ActivityLog::dispatch($activity);
                    }
                    $missionEmployees = MissionEmployee::where('mission_id', $mission->id)->get();
                    foreach ($missionEmployees as $items) {
                        $items->delete();
                    }
                    foreach ($request->reviewers as $reviewer) {
                        $missionEmployee = new MissionEmployee;
                        $missionEmployee->mission_id = $mission->id;
                        $missionEmployee->user_id = $reviewer;
                        $missionEmployee->is_reviewer = 1;
                        $missionEmployee->save();
                        $activity = ['message' => 'Mission: '.$mission->name.' has been updated and assigned to you by '.auth()->user()->name.' as reviewer.', 'type' => 'update', 'sender_id' => auth()->user()->id, 'receiver_id' => $reviewer];
                        ActivityLog::dispatch($activity);
                    }
                    foreach ($request->lancers as $lancer) {
                        $missionEmployee = new MissionEmployee;
                        $missionEmployee->mission_id = $mission->id;
                        $missionEmployee->user_id = $lancer;
                        $missionEmployee->is_reviewer = 0;
                        $missionEmployee->save();
                        $activity = ['message' => 'Mission: '.$mission->name.' has been updated and assigned to you by '.auth()->user()->name.'.', 'type' => 'update', 'sender_id' => auth()->user()->id, 'receiver_id' => $lancer];
                        ActivityLog::dispatch($activity);
                    }
                    if ($missionEmployee->save()) {
                        return ApiPayload::result('message', 'Mission created successfully.');
                    } else {
                        return ApiPayload::result('error', 'An error occurred. Please try again');
                    }
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again');
                }
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Builds the employee-facing list of assigned missions and their available filters.
     */
    public function view()
    {
        if (auth()->user()->hasPermissionTo('mission_view')) {
            $start = Carbon::now()->subMonthNoOverflow(1)->format('Y-m-d');
            $end = Carbon::now()->addMonthNoOverflow(1)->format('Y-m-d');
            $projects = Project::where('status', '1')->get();
            $employees = Employee::working()->get();
            $assignedMissions = MissionEmployee::where('user_id', auth()->user()->id)->get();
            $missions = [];
            foreach ($assignedMissions as $item) {
                $missions[] = Mission::where('id', $item->mission_id)->first();
            }
            $missionEmployees = MissionEmployee::all();

            return compact('assignedMissions', 'projects', 'employees', 'start', 'end', 'missions', 'missionEmployees');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns the selected project's members and the active employee choices for a mission.
     */
    public function lancers(Request $request)
    {
        $projectEmployees = ProjectEmployee::where('project_id', $request->id)->get();
        $employees = Employee::working()->get();

        return response()->json(['lancers' => $projectEmployees, 'employees' => $employees], 200);
    }

    /**
     * Returns mission assignments matching the requested date and employee filters.
     */
    public function filter(Request $request)
    {
        if ($request->start_date != null) {
            $start = Carbon::parse($request->start_date);
        } else {
            $start = null;
        }
        if ($request->end_date != null) {
            $end = Carbon::parse($request->end_date);
        } else {
            $end = null;
        }
        $projects = Project::where('status', '1')->get();
        $employees = Employee::working()->get();
        $employeeId = $request->employee;
        $projectId = $request->project;
        if ($start != null && $end != null && $employeeId != null && $projectId != null) {
            $missionEmployees = MissionEmployee::where('user_id', $employeeId)->get();
            $missions = Mission::whereBetween('date', [$start, $end])->where('project_id', $projectId)->orderBy('date', 'desc')->get();
        } elseif ($start != null && $end != null && $projectId != null) {
            $missionEmployees = MissionEmployee::get();
            $missions = Mission::whereBetween('date', [$start, $end])->where('project_id', $projectId)->orderBy('date', 'desc')->get();
        } elseif ($employeeId != null && $projectId != null) {
            $missionEmployees = MissionEmployee::where('user_id', $employeeId)->get();
            $missions = Mission::where('project_id', $projectId)->orderBy('date', 'desc')->get();
        } elseif ($start != null && $end != null && $employeeId != null) {
            $missionEmployees = MissionEmployee::where('user_id', $employeeId)->get();
            $missions = Mission::whereBetween('date', [$start, $end])->orderBy('date', 'desc')->get();
        } elseif ($start != null && $end != null) {
            $missionEmployees = MissionEmployee::get();
            $missions = Mission::whereBetween('date', [$start, $end])->orderBy('date', 'desc')->get();
        } elseif ($employeeId != null) {
            $missionEmployees = MissionEmployee::where('user_id', $employeeId)->get();
            $missions = Mission::orderBy('date', 'desc')->get();
        } else {
            $start = Carbon::now()->subMonthNoOverflow(1);
            $end = Carbon::now()->addMonthNoOverflow(1);
            $missions = Mission::whereBetween('date', [$start, $end])->orderBy('date', 'desc')->get();
            $missionEmployees = MissionEmployee::get();
        }
        $start = Carbon::parse($start)->toDateString();
        $end = Carbon::parse($end)->toDateString();

        return compact('missions', 'missionEmployees', 'projects', 'employees', 'start', 'end', 'employeeId', 'projectId');
    }

    /**
     * Updates the mission status and its employee assignments.
     */
    public function changeStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('mission_update')) {
            $mission = Mission::where('id', $request->id)->first();
            $mission->status = $request->status;
            if ($mission->save()) {
                $missionEmployees = MissionEmployee::where('mission_id', $request->id)->get();
                $assignedFlags = Flag::where('mission_id', $mission->id)->get();
                foreach ($assignedFlags as $item) {
                    $item->delete();
                }
                foreach ($missionEmployees as $missionEmployee) {
                    $flag = new Flag;
                    $flag->user_id = $missionEmployee->user_id;
                    $flag->date = Carbon::now()->format('Y-m-d');
                    $flag->project_id = $mission->project_id;
                    if ($request->status == 0) {
                        $flag->flag_id = config('variable.red_flag_id');
                        $flag->reason_id = config('variable.failure_reason_id');
                    } elseif ($request->status == 1) {
                        $flag->flag_id = config('variable.green_flag_id');
                        $flag->reason_id = config('variable.success_reason_id');
                    }
                    $flag->mission_id = $mission->id;
                    $flag->assigned_by = auth()->user()->id;
                    $flag->save();
                    if ($request->status == 0) {
                        $activity = ['message' => 'Flag: A Red flag for Mission - '.ucfirst($mission->name).' has been assigned to you.', 'type' => 'danger', 'sender_id' => auth()->user()->id, 'receiver_id' => $missionEmployee->user_id];
                    } else {
                        $activity = ['message' => 'Flag: A Green flag for Mission - '.ucfirst($mission->name).' has been assigned to you.', 'type' => 'success', 'sender_id' => auth()->user()->id, 'receiver_id' => $missionEmployee->user_id];
                    }
                    ActivityLog::dispatch($activity);
                    $this->sendAssignmentMail($flag->id);
                }
                if ($flag->save()) {
                    return response()->json(['success' => 'Status changed successfully.']);
                }
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Queues a notification for a mission assignment.
     */
    public function sendAssignmentMail($id)
    {
        $details = ['id' => $id];
        // send all mail in the queue.
        $job = (new SendFlagEmail($details))->delay(now());
        dispatch($job);
    }

    /**
     * Loads the mission and the current employee assignment details.
     */
    public function fetchDetails(Request $request)
    {
        $mission = Mission::where('id', $request->id)->first();
        if ($mission) {
            $missionEmployees = MissionEmployee::where('mission_id', $mission->id)->where('is_reviewer', '0')->get();
            $missionReviewers = MissionEmployee::where('mission_id', $mission->id)->where('is_reviewer', '1')->get();
            foreach ($missionEmployees as $key => $item) {
                $employees[] = $item->employee->fullName;
            }
            foreach ($missionReviewers as $key => $item) {
                $reviewers[] = $item->employee->fullName;
            }
            $leader = $mission->leader->name;
            $employees = implode(', ', $employees);
            $reviewers = implode(', ', $reviewers);

            return response()->json(['mission' => $mission, 'employees' => $employees, 'reviewers' => $reviewers, 'leader' => $leader], 200);
        }
    }
}
