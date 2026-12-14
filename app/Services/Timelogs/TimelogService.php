<?php

namespace App\Services\Timelogs;

use App\Actions\CreateLeaveRemark;
use App\Http\Requests\Timelogs\StoreTimelogRequest;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\Project;
use App\Models\ProjectEmployee;
use App\Models\ProjectManager;
use App\Models\Task;
use App\Models\TaskEmployee;
use App\Models\Timelog;
use App\Models\User;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TimelogService
{
    /**
     * Lists the signed-in employee's time logs with totals by review status.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('timelog_read')) {
            $projects = Project::where('status', 1)->orderBy('name', 'asc')->get();
            $employees = Employee::working()->orderBy('fname', 'asc')->get();
            $start = Carbon::now()->subDays(7)->format('Y-m-d');
            $end = Carbon::now()->format('Y-m-d');
            $role = auth()->user()->roles->first()->name;
            $timelogs = Timelog::where('user_id', auth()->user()->id)->where('date', '>', Carbon::now()->subMonthsNoOverflow(3))->orderBy('date', 'desc')->orderBy('start_time', 'desc')->get();
            $resubmitCount = $timelogs->where('status', 3)->count();
            $pendingCount = $timelogs->where('status', 2)->count();
            $approvedCount = $timelogs->where('status', 1)->count();
            $rejectedCount = $timelogs->where('status', 0)->count();

            return compact('timelogs', 'role', 'projects', 'start', 'end', 'employees', 'pendingCount', 'resubmitCount', 'rejectedCount', 'approvedCount');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads assigned projects and attendance records for a new employee time log.
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('timelog_create')) {
            $projects = [];
            $projectsEmployees = ProjectEmployee::where('employee_id', auth()->user()->employee->id)->with('project')->get();
            $projectManagers = ProjectManager::where('manager_id', auth()->user()->id)->where('is_sub_manager', '0')->get();
            $allProjects = $projectsEmployees->merge($projectManagers);
            $projects = $allProjects->pluck('project')->where('status', '1')->where('is_completed', '0');
            $attendances = Attendance::orderBy('created_at', 'desc')->where('user_id', auth()->user()->id)->whereDate('created_at', Carbon::now())->get();

            return compact('projects', 'attendances');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Records the employee's time against a project and task.
     */
    public function store(StoreTimelogRequest $request)
    {
        $user = $request->user();
        abort_unless($user->hasPermissionTo('timelog_create'), 403);
        $data = $request->validated();
        $project = Project::where('status', 1)->where('is_completed', 0)->findOrFail($data['project_id']);
        $isAssigned = $project->projectEmployee()->where('employee_id', $user->employee?->id)->exists()
            || $project->projectManagers()->where('manager_id', $user->id)->exists();
        abort_unless($isAssigned || $user->hasRole('admin'), 403, 'You are not assigned to this project.');

        $date = now()->subDays((int) ($data['date'] ?? 0))->toDateString();
        $duration = Carbon::parse($data['start_time'])->diffInMinutes(Carbon::parse($data['end_time']), true);
        if ($duration > 240) {
            return sendResponse([], 'A timelog may not exceed four hours.', 400);
        }

        return DB::transaction(function () use ($user, $project, $data, $date, $duration) {
            User::query()->lockForUpdate()->findOrFail($user->id);
            $overlap = Timelog::where('user_id', $user->id)->where('date', $date)
                ->where('start_time', '<', $data['end_time'])->where('end_time', '>', $data['start_time'])->exists();
            if ($overlap) {
                return sendResponse([], 'Timelog for this time period already exists. Please check again.', 400);
            }

            $task = isset($data['task_id'])
                ? Task::where('project_id', $project->id)->findOrFail($data['task_id'])
                : null;
            if ($task && $task->status == config('variable.task_completed_status_id')) {
                return sendResponse([], 'Task already marked as completed.', 400);
            }

            if (isset($data['sub_task_id'])) {
                $subTask = TaskEmployee::where('user_id', $user->id)->whereHas('task', fn ($query) => $query->where('project_id', $project->id))
                    ->findOrFail($data['sub_task_id']);
                if ($task && $subTask->task_id != $task->id) {
                    return sendResponse([], 'The subtask must belong to the selected task.', 422);
                }
                if ($subTask->deadline && Carbon::parse($subTask->deadline)->lt(Carbon::parse($date))) {
                    return sendResponse([], 'Task deadline already passed.', 400);
                }
                $loggedMinutes = Timelog::where('sub_task_id', $subTask->id)->get(['start_time', 'end_time'])->sum('total_duration') / 60;
                if ($loggedMinutes + $duration > $subTask->estimated_hours * 60 * 1.25) {
                    return sendResponse([], 'Task estimated hours exceeded.', 400);
                }
            }

            $timelog = Timelog::create(array_replace($data, ['user_id' => $user->id, 'date' => $date]));

            return sendResponse($timelog, 'Timelog saved successfully.', 201);
        });
    }

    /**
     * Loads the employee's time log and the project and task choices used for corrections.
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('timelog_update')) {
            $role = auth()->user()->roles->first()->name;
            $timelog = Timelog::where('id', $id)->where('user_id', auth()->user()->id)->first();
            if ($timelog) {
                $projects = [];
                $tasks = [];
                $employee = Employee::where('user_id', auth()->user()->id)->first();
                if ($employee) {
                    if ($timelog->user_id == auth()->user()->id && $timelog->status == 2) {
                        $employeeTasks = TaskEmployee::where('user_id', auth()->user()->id)->where('status', '2')->get();
                        $allTasks = Task::where('project_id', $timelog->project_id)->whereIn('status', [config('variable.task_in_progress_status_id'), config('variable.task_default_status_id'), config('variable.task_reopened_status_id')])->get();
                        foreach ($allTasks as $task) {
                            $employeeTasks = TaskEmployee::where('task_id', $task->id)->where('user_id', $timelog->user_id)->where('status', '2')->with('task')->get();
                            if ($employeeTasks) {
                                foreach ($employeeTasks as $employeeTask) {
                                    $tasks[] = $employeeTask;
                                }
                            }
                        }
                        $projectsEmployees = ProjectEmployee::where('employee_id', auth()->user()->employee->id)->with('project')->get();
                        $projectManagers = ProjectManager::where('manager_id', auth()->user()->id)->where('is_sub_manager', '0')->get();
                        $allProjects = $projectsEmployees->merge($projectManagers);
                        $projects = $allProjects->pluck('project')->where('status', '1')->where('is_completed', '0');
                    }

                    return compact('timelog', 'employee', 'projects', 'role', 'tasks');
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
     * Updates an employee time log and its task association where applicable.
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('timelog_update')) {
            $timelog = Timelog::where('id', $id)->where('user_id', auth()->user()->id)->first();
            if ($timelog) {
                if ($request->type == 'null') {
                    $type = null;
                } else {
                    $type = $request->type;
                }
                $startTime = Carbon::parse($request->start_time);
                $endTime = Carbon::parse($request->end_time);
                $difference = $endTime->diffInMinutes($startTime, true);
                // If User Selects Sub Tasks
                if ($request->sub_task_id) {
                    $taskTimelogs = Timelog::where('sub_task_id', $request->sub_task_id)->where('id', '!=', $id)->get();
                    $subTask = TaskEmployee::where('user_id', auth()->user()->id)->where('id', $request->sub_task_id)->first();
                    $timelogDifference = 0;
                    foreach ($taskTimelogs as $taskTimelog) {
                        $timelogStartTime = Carbon::parse($taskTimelog->start_time);
                        $timelogEndTime = Carbon::parse($taskTimelog->end_time);
                        $timelogDifference += $timelogEndTime->diffInMinutes($timelogStartTime, true);
                    }
                    $timelogDifference += $difference;
                    if ($timelogDifference > $subTask->estimated_hours * 60 * 1.25) {
                        return ApiPayload::result('error', 'Task Estimated Hours Exceeded. Please check and try again.');
                    }
                }
                if ($difference <= 240) {
                    if ($request->start_time < $request->end_time) {
                        $timelog->start_time = $request->start_time;
                        $timelog->end_time = $request->end_time;
                        $timelog->meeting_type = $request->meeting_type;
                        $timelog->task_id = $request->task_id;
                        $timelog->sub_task_id = $request->sub_task_id;
                        $timelog->memo = $request->memo;
                        $timelog->type = $type;
                        if ($timelog->update()) {
                            return ApiPayload::result('message', 'Timelog Updated Successfully');
                        } else {
                            return ApiPayload::result('error', 'An error occurred. Please try again');
                        }
                    } else {
                        return ApiPayload::result('error', 'Start time must be less than the end time.');
                    }
                } else {
                    return ApiPayload::result('error', "Can't create timelog greater than 4 hours. Check again.");
                }
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads the signed-in user's time log and the form options for resubmission.
     */
    public function resubmitEdit($id)
    {
        try {
            /** @var User */
            $authUser = auth()->user();
            abort_if($authUser->cannot('timelog_resubmit'), 403, 'Unauthorized access.');
            /** @var ?Timelog */
            $timelog = Timelog::where('id', $id)->where('user_id', $authUser->id)->first();
            abort_if(is_null($timelog) || $timelog->user_id != $authUser->id, 404, 'Timelog record doesn\'t exist.');
            $authUser->load('employee:id,user_id');
            $projects = Project::where('status', 1)->where('is_completed', 0)->where(function ($query) use ($authUser) {
                $query->when(! is_null($authUser->employee), function ($query) use ($authUser) {
                    $query->whereRelation('projectEmployee', 'employee_id', $authUser->employee->id)->orWhereRelation('managers', 'manager_id', $authUser->id);
                }, function ($query) use ($authUser) {
                    $query->whereRelation('managers', 'manager_id', $authUser->id);
                });
            })->get();

            return compact('timelog', 'projects');
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    /**
     * Applies the employee's corrections and returns the time log for review.
     */
    public function resubmitUpdate(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('timelog_resubmit')) {
            $timelog = Timelog::where('id', $id)->where('user_id', auth()->user()->id)->first();
            if ($timelog) {
                $startTime = Carbon::parse($request->start_time);
                $endTime = Carbon::parse($request->end_time);
                $difference = $endTime->diffInMinutes($startTime, true);
                if ($request->type == 'null') {
                    $type = null;
                } else {
                    $type = $request->type;
                }
                // If User Selects Sub Tasks
                if ($request->sub_task_id) {
                    $taskTimelogs = Timelog::where('sub_task_id', $request->sub_task_id)->where('id', '!=', $id)->get();
                    $subTask = TaskEmployee::where('user_id', auth()->user()->id)->where('id', $request->sub_task_id)->first();
                    $timelogDifference = 0;
                    foreach ($taskTimelogs as $taskTimelog) {
                        $timelogStartTime = Carbon::parse($taskTimelog->start_time);
                        $timelogEndTime = Carbon::parse($taskTimelog->end_time);
                        $timelogDifference += $timelogEndTime->diffInMinutes($timelogStartTime, true);
                    }
                    $timelogDifference += $difference;
                    if ($timelogDifference > $subTask->estimated_hours * 60 * 1.25) {
                        return ApiPayload::result('error', 'Task Estimated Hours Exceeded. Please check and try again.');
                    }
                }
                if ($difference <= 240) {
                    if ($request->start_time < $request->end_time) {
                        $timelog->user_id = auth()->user()->id;
                        $timelog->start_time = $request->start_time;
                        $timelog->end_time = $request->end_time;
                        $timelog->meeting_type = $request->meeting_type;
                        $timelog->memo = $request->memo;
                        $timelog->status = 2;
                        $timelog->task_id = $request->task_id;
                        $timelog->sub_task_id = $request->sub_task_id;
                        $timelog->type = $type;
                        if ($timelog->save()) {
                            return ApiPayload::result('message', 'Timelog Updated Successfully');
                        } else {
                            return ApiPayload::result('error', 'An error occurred. Please try again');
                        }
                    }
                } else {
                    return ApiPayload::result('error', "Can't create timelog greater than 4 hours. Check again.");
                }
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Lists project tasks the employee can select when recording time.
     */
    public function fetchTasks(Request $request)
    {
        $allTasks = Task::where('project_id', $request->id)->whereIn('status', [config('variable.task_in_progress_status_id'), config('variable.task_default_status_id'), config('variable.task_reopened_status_id')])->get();
        $tasks = [];
        foreach ($allTasks as $task) {
            $employeeTasks = TaskEmployee::where('task_id', $task->id)->where('user_id', $request->employeeId)->where('status', '2')->with('task')->get();
            if ($employeeTasks) {
                foreach ($employeeTasks as $employeeTask) {
                    $tasks[] = $employeeTask;
                }
            }
        }

        return response()->json(['data' => $tasks], 200);
    }

    /**
     * Removes the selected employee time log.
     */
    public function destroy($id)
    {
        if (auth()->user()->hasPermissionTo('timelog_delete')) {
            $timelog = Timelog::where('id', $id)->where('user_id', auth()->user()->id)->where('status', '2')->first();
            if ($timelog) {
                if ($timelog->delete()) {
                    return ApiPayload::result('message', 'Timelog Deleted Successfully.');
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

    // ! Not in use.
    /**
     * Loads the eligible project choices for a request to log work during leave.
     */
    public function createWorkingLeave()
    {
        $projects = Project::where('status', '1')->where('is_completed', '0')->whereHas('projectEmployee.employee', function (Builder $query) {
            $query->where('id', auth()->user()->employee->id);
            // assigned to self
        })->orWhereHas('projectManager', function (Builder $query) {
            $query->where('is_sub_manager', '0')->where('manager_id', auth()->user()->id);
            // or is a manager
        })->get();

        return compact('projects');
    }

    // ! Not in use.
    /**
     * Validates the request date and records the request to log work during leave.
     */
    public function storeWorkingLeave(Request $request)
    {
        $date = Carbon::createFromFormat('d/m/Y', $request->date);
        if ($date < Carbon::now()->subDays(15)) {
            return ApiPayload::result('error', "Request can't be applied after 15 days of date.");
        }
        $existingWorkingDayLeave = Leave::where('employee_id', auth()->user()->employee->id)->where('date', date('Y-m-d', strtotime($date)))->where('leave_type_id', config('variable.working_leave_type_id'))->first();
        if ($existingWorkingDayLeave) {
            return ApiPayload::result('error', 'A working day request for this date already exists, please check and retry.');
        }
        $existingHoliday = Holiday::whereDate('date', $date)->forEmployee()->nonDiscretionary()->exists();
        if (! ($date->isSaturday() || $date->isSunday() || $existingHoliday)) {
            return ApiPayload::result('error', "Please check date as it's not a weekend or a holiday.");
        }
        $project = Project::where('id', $request->project_id)->first();
        if (is_null($project)) {
            return ApiPayload::result('error', 'Project not found, please retry.');
        }
        $task = TaskEmployee::where('id', $request->task_id)->with('task:id,name')->first();
        $taskName = $task->task->name;
        $requestedBy = User::where('id', $request->requested_by)->select(['id', 'name'])->first();
        $leave = new Leave;
        $leave->employee_id = auth()->user()->employee->id;
        $leave->leave_type_id = config('variable.working_leave_type_id');
        $leave->is_sanctioned = false;
        $leave->assigned_to = $requestedBy->id;
        $leave->duration = $request->duration;
        $leave->date = $date;
        $leave->memo = 'Working day leave ('.($request->duration == 'half' ? 'half' : 'full').') requested by '.$requestedBy->name.' for Project: '.$project->name.' and Task: '.$taskName;
        if ($leave->save()) {
            (new CreateLeaveRemark)->handle($leave->id, "EWD leave assigned to {$requestedBy->name} successfully.", true);

            return ApiPayload::result('message', 'Requested successfully.');
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    // ! Not in use.
    /**
     * Returns the selected project's owner and lead as choices for the requester.
     */
    public function fetchRequestedBy(Request $request)
    {
        /** @var Project|null */
        $project = Project::where('id', $request->project_id)->with(['Owner:id,name', 'Lead:id,name'])->first();
        if (is_null($project)) {
            return response()->json(['error' => 'Project not found.'], 404);
        }
        $allTasks = Task::where('project_id', $project->id)->whereIn('status', [config('variable.task_in_progress_status_id'), config('variable.task_default_status_id'), config('variable.task_reopened_status_id')])->get();
        $tasks = [];
        foreach ($allTasks as $task) {
            $employeeTasks = TaskEmployee::where('task_id', $task->id)->where('user_id', auth()->user()->id)->where('status', '2')->with('task')->get();
            if ($employeeTasks) {
                foreach ($employeeTasks as $employeeTask) {
                    $tasks[] = $employeeTask;
                }
            }
        }
        $requestedBy = [];
        $projectManagers = ProjectManager::where('project_id', $project->id)->where('is_sub_manager', '0')->with('User:id,name')->get();
        foreach ($projectManagers as $projectManager) {
            $requestedBy[$projectManager->manager_id] = $projectManager->User->name;
        }
        if ($project->owner_id && ! in_array($project->owner_id, $requestedBy)) {
            $requestedBy[$project->owner_id] = $project->Owner->name;
        }
        if ($project->lead && ! in_array($project->lead, $requestedBy)) {
            $requestedBy[$project->lead] = $project->Lead->name;
        }
        $requestedBy = array_unique($requestedBy);

        return response()->json(['requestedBy' => $requestedBy, 'tasks' => $tasks], 200);
    }
}
