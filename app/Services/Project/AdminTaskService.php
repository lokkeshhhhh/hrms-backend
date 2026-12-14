<?php

namespace App\Services\Project;

use App\Events\ActivityLog;
use App\Exports\TaskMISExport;
use App\Models\Dropdown;
use App\Models\Employee;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\ProjectEmployee;
use App\Models\ProjectManager;
use App\Models\Task;
use App\Models\TaskEmployee;
use App\Models\Timelog;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class AdminTaskService
{
    /**
     * Lists administrative tasks with their assignments, consumed time, and project and employee filters.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('task_read')) {
            $totalConsumedTime = [];
            $projects = Project::where('status', 1)->where('is_completed', '0')->orderBy('name', 'asc')->get();
            $employees = Employee::working()->orderBy('fname', 'asc')->get();
            $start = Carbon::now()->subMonthNoOverflow(3)->format('Y-m-d');
            $end = Carbon::now()->addMonthNoOverflow(1)->format('Y-m-d');
            $tasks = [];
            if (auth()->user()->hasRole('admin')) {
                $role = 'admin';
                $tasks = Task::whereBetween('created_at', [$start, $end])->orderBy('created_at', 'desc')->get();
            } else {
                $role = 'manager';
                $allTasks = Task::whereBetween('created_at', [$start, $end])->orderBy('created_at', 'desc')->get();
                foreach ($allTasks as $task) {
                    if ($task->project->projectManagers) {
                        foreach ($task->project->projectManagers as $manager) {
                            if ($manager->manager_id == auth()->user()->id) {
                                $tasks[] = $task;
                            }
                        }
                    }
                }
            }
            $taskEmployees = [];
            foreach ($tasks as $task) {
                $taskEmployees[$task->id] = TaskEmployee::where('task_id', $task->id)->get();
                $taskTimelogs = Timelog::where('task_id', $task->id)->get();
                $consumedTime = 0;
                $totalMinutes = 0;
                $totalMinuteDuration = 0;
                $totalHourDuration = 0;
                foreach ($taskTimelogs as $timelog) {
                    $startTime = Carbon::parse($timelog->start_time);
                    $endTime = Carbon::parse($timelog->end_time);
                    $consumedTime += $endTime->diffInSeconds($startTime, true);
                }
                $totalMinutes = (int) ($consumedTime / 60);
                $totalHourDuration = (int) ($totalMinutes / 60);
                $totalMinuteDuration = (int) ($totalMinutes % 60);
                $totalConsumedTime[$task->id] = $totalHourDuration.'H '.$totalMinuteDuration.'M';
            }
            $this->addTaskProgress($tasks);

            return compact('tasks', 'role', 'start', 'end', 'projects', 'employees', 'taskEmployees', 'totalConsumedTime');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads projects, task types, and priorities for a new project task.
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('task_create')) {
            if (auth()->user()->hasRole('admin')) {
                $role = 'admin';
                $projects = Project::where('status', '1')->where('is_completed', '0')->orderBy('name', 'asc')->get();
            } else {
                $role = 'manager';
                $projects = [];
                $projectManagers = ProjectManager::where('manager_id', auth()->user()->id)->get();
                foreach ($projectManagers as $key => $projectManager) {
                    $project = Project::where('id', $projectManager->project_id)->where('is_completed', 0)->where('status', '1')->first();
                    if ($project) {
                        $projects[] = $project;
                    }
                }
                $projects = collect($projects)->sortBy('name');
            }
            $types = Dropdown::where('key', 'task_type')->where('status', '1')->get();
            $priorities = Dropdown::where('key', 'task_priority')->where('status', '1')->get();

            return compact('projects', 'types', 'priorities', 'role');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Creates a project task and associates the selected milestone and employees where applicable.
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('task_create')) {
            if (auth()->user()->hasRole('admin')) {
                $role = 'admin';
            } else {
                $role = 'manager';
            }
            if ($request->milestone_id) {
                $milestone = Milestone::where('id', $request->milestone_id)->first();
                if (Carbon::parse($milestone->end_date) < Carbon::parse($request->deadline)) {
                    return ApiPayload::result('error', 'Task deadline should be equal or less then the milestone deadline. Please check.');
                }
            }
            $task = new Task;
            $task->project_id = $request->project_id;
            $task->milestone_id = $request->milestone_id;
            $task->created_by = auth()->user()->id;
            $task->priority = $request->priority;
            $task->name = $request->name;
            $task->description = $request->description;
            $task->deadline = $request->deadline;
            $task->estimated_hours = 0;
            $task->type = $request->type;
            $task->status = config('variable.task_default_status_id');
            $route = $role.'.task.create';
            if ($request->is_recurring) {
                if ($request->recurring_time_type == 'day') {
                    $recurringDate = Carbon::now()->addDays($request->recurring_time_value);
                } elseif ($request->recurring_time_type == 'week') {
                    $recurringDate = Carbon::now()->addWeeks($request->recurring_time_value);
                } else {
                    $recurringDate = Carbon::now()->addMonths($request->recurring_time_value);
                }
                $task->recurring_time_type = $request->recurring_time_type;
                $task->recurring_time_value = $request->recurring_time_value;
                $task->recurring_date = $recurringDate;
            }
            $totalEstimatedTime = 0;
            if ($task->save()) {
                $sno = 0;
                foreach ($request->task_employee['sno'] as $key => $item) {
                    if (isset($request->task_employee['employee'][$key])) {
                        if (Carbon::parse($request->task_employee['deadline'][$key]) > Carbon::parse($task->deadline)) {
                            return ApiPayload::result('error', "Employee task deadline can't be more than the task deadline.");
                        } else {
                            $taskEmployee = new TaskEmployee;
                            $taskEmployee->task_id = $task->id;
                            $taskEmployee->user_id = $request->task_employee['employee'][$key];
                            $taskEmployee->details = $request->task_employee['details'][$key];
                            $taskEmployee->estimated_hours = $request->task_employee['estimated_hours'][$key];
                            $taskEmployee->deadline = $request->task_employee['deadline'][$key];
                            $taskEmployee->save();
                            $totalEstimatedTime += $request->task_employee['estimated_hours'][$key];
                            $activity = ['message' => 'Task: '.$task->name.' has been assigned to you by '.auth()->user()->name.'.', 'type' => 'create', 'sender_id' => auth()->user()->id, 'receiver_id' => $taskEmployee->user_id];
                            ActivityLog::dispatch($activity);
                        }
                    }
                }
                if ($taskEmployee->save()) {
                    $status = 'new';
                    $task->estimated_hours = $totalEstimatedTime;
                    $task->update();

                    // $this->sendNotification($task->id, $status);
                    return ApiPayload::result('message', 'Task Created Successfully.');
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
     * Loads task assignments, project milestones, and the options required to edit a task.
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('task_update')) {
            $task = Task::where('id', $id)->first();
            $milestones = Milestone::where('project_id', $task->project_id)->orderBy('end_date', 'asc')->get();
            if ($task) {
                $taskEmployees = TaskEmployee::where('task_id', $id)->get();
                if (auth()->user()->hasRole('admin')) {
                    $projects = Project::where('status', '1')->where('is_completed', '0')->get();
                    $role = 'admin';
                } else {
                    $role = 'manager';
                    $projects = [];
                    $projectManagers = ProjectManager::where('manager_id', auth()->user()->id)->get();
                    foreach ($projectManagers as $key => $projectManager) {
                        $project = Project::where('id', $projectManager->project_id)->where('is_completed', 0)->where('status', '1')->first();
                        if ($project) {
                            $projects[] = $project;
                        }
                    }
                    $projects = collect($projects)->sortBy('name');
                }
                $projectEmployees = ProjectEmployee::where('project_id', $task->project_id)->get();
                $projectManagers = ProjectManager::where('project_id', $task->project_id)->get();
                $employees = [];
                foreach ($projectEmployees as $employee) {
                    $employees[] = Employee::where('id', $employee->employee_id)->first();
                }
                foreach ($projectManagers as $manager) {
                    $employees[] = Employee::where('user_id', $manager->manager_id)->first();
                }
                $types = Dropdown::where('key', 'task_type')->where('status', '1')->get();
                $priorities = Dropdown::where('key', 'task_priority')->where('status', '1')->get();
                $statuses = Dropdown::where('key', 'task_status')->where('status', '1')->get();

                return compact('task', 'projects', 'types', 'priorities', 'employees', 'statuses', 'role', 'taskEmployees', 'milestones');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Updates the task, milestone, and employee assignments.
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('task_update')) {
            $task = Task::where('id', $id)->first();
            if ($task) {
                if ($request->milestone_id) {
                    $milestone = Milestone::where('id', $request->milestone_id)->first();
                    if (Carbon::parse($milestone->end_date) < Carbon::parse($task->deadline)) {
                        return ApiPayload::result('error', 'Task deadline should be equal or less then the milestone deadline. Please check.');
                    }
                }
                $task->project_id = $request->project_id;
                $task->milestone_id = $request->milestone_id;
                $task->priority = $request->priority;
                $task->name = $request->name;
                $task->description = $request->description;
                $task->deadline = $request->deadline;
                $task->estimated_hours = 0;
                $task->type = $request->type;
                $totalEstimatedTime = 0;
                if ($task->update()) {
                    if (isset($request->task_employee['id'])) {
                        TaskEmployee::where('task_id', $task->id)->whereNotIn('id', $request->task_employee['id'])->delete();
                    } else {
                        TaskEmployee::where('task_id', $task->id)->delete();
                    }
                    if (isset($request->task_employee['sno'])) {
                        foreach ($request->task_employee['sno'] as $key => $item) {
                            if (isset($request->task_employee['employee'][$key])) {
                                if (isset($request->task_employee['id'][$key])) {
                                    $taskEmployee = TaskEmployee::where('id', $request->task_employee['id'][$key])->first();
                                    if ($taskEmployee) {
                                        if (Carbon::parse($request->task_employee['deadline'][$key]) > Carbon::parse($task->deadline)) {
                                            return ApiPayload::result('error', "Employee task deadline can't be more than the task deadline.");
                                        } else {
                                            $taskEmployee->task_id = $task->id;
                                            $taskEmployee->user_id = $request->task_employee['employee'][$key];
                                            $taskEmployee->details = $request->task_employee['details'][$key];
                                            $taskEmployee->estimated_hours = $request->task_employee['estimated_hours'][$key];
                                            $taskEmployee->deadline = $request->task_employee['deadline'][$key];
                                            $taskEmployee->status = $request->task_employee['status'][$key];
                                            $taskEmployee->update();
                                            $totalEstimatedTime += $request->task_employee['estimated_hours'][$key];
                                            $activity = ['message' => 'Task: '.$task->name.' has been updated by '.auth()->user()->name.'.', 'type' => 'update', 'sender_id' => auth()->user()->id, 'receiver_id' => $taskEmployee->user_id];
                                            ActivityLog::dispatch($activity);
                                        }
                                    } elseif (Carbon::parse($request->task_employee['deadline'][$key]) > Carbon::parse($task->deadline)) {
                                        return ApiPayload::result('error', "Employee task deadline can't be more than the task deadline.");
                                    } else {
                                        $taskEmployee = new TaskEmployee;
                                        $taskEmployee->task_id = $task->id;
                                        $taskEmployee->user_id = $request->task_employee['employee'][$key];
                                        $taskEmployee->details = $request->task_employee['details'][$key];
                                        $taskEmployee->estimated_hours = $request->task_employee['estimated_hours'][$key];
                                        $taskEmployee->deadline = $request->task_employee['deadline'][$key];
                                        $taskEmployee->status = $request->task_employee['status'][$key];
                                        $taskEmployee->save();
                                        $totalEstimatedTime += $request->task_employee['estimated_hours'][$key];
                                        $activity = ['message' => 'Task: '.$task->name.' has been updated by '.auth()->user()->name.'.', 'type' => 'update', 'sender_id' => auth()->user()->id, 'receiver_id' => $taskEmployee->user_id];
                                        ActivityLog::dispatch($activity);
                                    }
                                } else {
                                    $taskEmployee = new TaskEmployee;
                                    $taskEmployee->task_id = $task->id;
                                    $taskEmployee->user_id = $request->task_employee['employee'][$key];
                                    $taskEmployee->details = $request->task_employee['details'][$key];
                                    $taskEmployee->estimated_hours = $request->task_employee['estimated_hours'][$key];
                                    $taskEmployee->deadline = $request->task_employee['deadline'][$key];
                                    $taskEmployee->status = $request->task_employee['status'][$key];
                                    $taskEmployee->save();
                                    $totalEstimatedTime += $request->task_employee['estimated_hours'][$key];
                                    $activity = ['message' => 'Task: '.$task->name.' has been updated by '.auth()->user()->name.'.', 'type' => 'update', 'sender_id' => auth()->user()->id, 'receiver_id' => $taskEmployee->user_id];
                                    ActivityLog::dispatch($activity);
                                }
                            }
                        }
                        if ($taskEmployee->save()) {
                            $status = 'updated';
                            $task->estimated_hours = $totalEstimatedTime;
                            $task->update();

                            // $this->sendNotification($task->id, $status);
                            return ApiPayload::result('message', 'Task Updated Successfully');
                        } else {
                            return ApiPayload::result('error', 'An error occurred. Please try again.');
                        }
                    }

                    return ApiPayload::result('message', 'Task Updated Successfully');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Removes the selected project task.
     */
    public function destroy($id)
    {
        if (auth()->user()->hasPermissionTo('task_delete')) {
            $task = Task::where('id', $id)->withCount('Timelogs')->withCount('TimelogRequests')->first();
            if ($task->timelogs_count || $task->timelog_requests_count) {
                return ApiPayload::result('error', 'This task is linked with '.($task->timelogs_count ? 'timelog(s)' : 'timelog request(s)').', and hence cannot be deleted. Please check and try again.');
            } elseif ($task) {
                $taskEmployees = TaskEmployee::where('task_id', $task->id)->delete();
                if ($task->delete()) {
                    return ApiPayload::result('message', 'Task Deleted Successfully');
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
     * Returns project members and managers for the task assignment form.
     */
    public function fetchEmployees(Request $request)
    {
        $projectEmployees = ProjectEmployee::where('project_id', $request->id)->get();
        $projectManagers = ProjectManager::where('project_id', $request->id)->get();
        $employees = [];
        foreach ($projectEmployees as $projectEmployee) {
            $employee = Employee::where('id', $projectEmployee->employee_id)->select(['id', 'user_id', 'fname', 'mname', 'lname'])->first();
            if (! is_null($employee)) {
                array_push($employees, $employee);
            }
        }
        foreach ($projectManagers as $projectManager) {
            $employee = Employee::where('user_id', $projectManager->manager_id)->select(['id', 'user_id', 'fname', 'mname', 'lname'])->first();
            if (! is_null($employee)) {
                array_push($employees, $employee);
            }
        }

        return response()->json(['data' => $employees]);
    }

    /**
     * Completes the task and unfinished employee assignments and approves time logs when the project enables it.
     */
    public function markComplete(Request $request)
    {
        if (auth()->user()->hasPermissionTo('task_update')) {
            $task = Task::where('id', $request->id)->first();
            if (! $task) {
                return response()->json(['error' => 'Task not found, please retry.']);
            }
            $taskEmployees = TaskEmployee::where('task_id', $task->id)->whereIn('status', ['0', '2'])->get();
            // if (count($taskEmployees) > 0) {
            //     return response()->json(['error' => 'One or more sub tasks are not marked as completed. Please check and try again.']);
            // } else {
            foreach ($taskEmployees as $item) {
                $item->status = 1;
                $item->task_completion_date = Carbon::now();
                $item->update();
            }
            $task->status = config('variable.task_completed_status_id');
            $task->task_completion_date = Carbon::now();
            $task->completed_by = auth()->user()->id;
            if ($task->update()) {
                $isTimelogApprove = Project::where('id', $task->project_id)->value('auto_approve_task_tls');
                if ($isTimelogApprove) {
                    $timelogs = Timelog::where('task_id', $task->id)->where('status', '2')->get();
                    foreach ($timelogs as $timelog) {
                        $timelog->status = 1;
                        $timelog->update();
                    }
                }

                return response()->json(['success' => 'Status Changed Successfully.']);
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return response()->json(['error' => 'Unauthorised Access']);
        }
    }

    /**
     * Sets the reopened status, clears the completion date, and increments the reopen count.
     */
    public function reopen(Request $request)
    {
        if (auth()->user()->hasPermissionTo('task_update')) {
            $task = Task::where('id', $request->id)->first();
            if ($task) {
                $task->status = config('variable.task_reopened_status_id');
                $task->task_completion_date = null;
                // reset to default value if task is reopened.
                $task->reopened_count += 1;
                if ($task->save()) {
                    return response()->json(['success' => 'Status Changed Successfully.']);
                } else {
                    return response()->json(['error' => 'An error occurred. Please try again.']);
                }
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return response()->json(['error' => 'Unauthorised Access']);
        }
    }

    /**
     * Records administrative authorization of the selected task.
     */
    public function authorise(Request $request)
    {
        if (auth()->user()->hasPermissionTo('task_update')) {
            $task = Task::where('id', $request->id)->first();
            if ($task) {
                $task->authorised_by = auth()->user()->id;
                $task->is_authorised = 1;
                if ($task->update()) {
                    return response()->json(['success' => 'Status Changed Successfully.']);
                } else {
                    return response()->json(['error' => 'An error occurred. Please try again.']);
                }
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return response()->json(['error' => 'Unauthorised Access']);
        }
    }

    /**
     * Filters the administrative task listing by the requested project, employee, date, and status criteria.
     */
    public function filter(Request $request)
    {
        if ($request->start_date) {
            $start = $request->start_date;
        } else {
            $start = Carbon::now()->subMonthNoOverflow(3)->format('Y-m-d');
        }
        if ($request->end_date) {
            $end = $request->end_date;
        } else {
            $end = Carbon::now()->addMonthNoOverflow(1)->format('Y-m-d');
        }
        $projectId = $request->project;
        $employeeId = $request->employee;
        $totalConsumedTime = [];
        $projects = Project::where('status', 1)->where('is_completed', '0')->orderBy('name', 'asc')->get();
        $employees = Employee::working()->orderBy('fname', 'asc')->get();
        $tasks = [];
        if (auth()->user()->hasRole('admin')) {
            $role = 'admin';
            if ($start != null && $end != null && $employeeId != null && $projectId != null) {
                $employeeTasks = TaskEmployee::where('user_id', $employeeId)->get();
                foreach ($employeeTasks as $employeeTask) {
                    $allTask = Task::where('id', $employeeTask->task_id)->whereBetween('created_at', [$start, $end])->where('project_id', $projectId)->orderBy('created_at', 'desc')->first();
                    if ($allTask) {
                        $task[] = $allTask;
                        $tasks = collect($task)->unique('id');
                    }
                }
            } elseif ($start != null && $end != null && $employeeId != null) {
                $employeeTasks = TaskEmployee::where('user_id', $employeeId)->get();
                foreach ($employeeTasks as $employeeTask) {
                    $allTask = Task::where('id', $employeeTask->task_id)->whereBetween('created_at', [$start, $end])->orderBy('created_at', 'desc')->first();
                    if ($allTask) {
                        $task[] = $allTask;
                        $tasks = collect($task)->unique('id');
                    }
                }
            } elseif ($start != null && $end != null && $projectId != null) {
                $tasks = Task::whereBetween('created_at', [$start, $end])->where('project_id', $projectId)->orderBy('created_at', 'desc')->get();
            } else {
                $tasks = Task::whereBetween('created_at', [$start, $end])->orderBy('created_at', 'desc')->get();
            }
        } else {
            $role = 'manager';
            if ($start != null && $end != null && $projectId != null) {
                $allTasks = Task::whereBetween('created_at', [$start, $end])->where('project_id', $projectId)->orderBy('created_at', 'desc')->get();
            } else {
                $allTasks = Task::whereBetween('created_at', [$start, $end])->orderBy('created_at', 'desc')->get();
            }
            foreach ($allTasks as $task) {
                if ($task->project) {
                    if ($task->created_by == auth()->user()->id) {
                        $tasks[] = $task;
                    }
                }
            }
        }
        $taskEmployees = [];
        foreach ($tasks as $task) {
            $taskEmployees[$task->id] = TaskEmployee::where('task_id', $task->id)->get();
            $taskTimelogs = Timelog::where('task_id', $task->id)->get();
            $consumedTime = 0;
            $totalMinutes = 0;
            $totalMinuteDuration = 0;
            $totalHourDuration = 0;
            foreach ($taskTimelogs as $timelog) {
                $startTime = Carbon::parse($timelog->start_time);
                $endTime = Carbon::parse($timelog->end_time);
                $consumedTime += $endTime->diffInSeconds($startTime, true);
            }
            $totalMinutes = (int) ($consumedTime / 60);
            $totalHourDuration = (int) ($totalMinutes / 60);
            $totalMinuteDuration = (int) ($totalMinutes % 60);
            $totalConsumedTime[$task->id] = $totalHourDuration.'H '.$totalMinuteDuration.'M';
        }
        $this->addTaskProgress($tasks);

        return compact('tasks', 'role', 'start', 'end', 'projects', 'employees', 'taskEmployees', 'totalConsumedTime', 'projectId', 'employeeId');
    }

    /**
     * Loads the task, assigned employees, and total time recorded against it.
     */
    public function view($id)
    {
        if (auth()->user()->hasPermissionTo('task_read')) {
            if (auth()->user()->hasRole('admin')) {
                $role = 'admin';
            } else {
                $role = 'manager';
            }
            $totalConsumedTime = [];
            $task = Task::where('id', $id)->first();
            $taskEmployees = TaskEmployee::where('task_id', $task->id)->get();
            foreach ($taskEmployees as $employee) {
                $taskTimelogs = Timelog::where('sub_task_id', $employee->id)->where('user_id', $employee->user_id)->get();
                $consumedTime = 0;
                $totalMinutes = 0;
                $totalMinuteDuration = 0;
                $totalHourDuration = 0;
                foreach ($taskTimelogs as $timelog) {
                    $startTime = Carbon::parse($timelog->start_time);
                    $endTime = Carbon::parse($timelog->end_time);
                    $consumedTime += $endTime->diffInSeconds($startTime, true);
                }
                $totalMinutes = (int) ($consumedTime / 60);
                $totalHourDuration = (int) ($totalMinutes / 60);
                $totalMinuteDuration = (int) ($totalMinutes % 60);
                $totalConsumedTime[] = $totalHourDuration.'H '.$totalMinuteDuration.'M';
            }

            return compact('task', 'taskEmployees', 'role', 'totalConsumedTime');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads an existing task and the form options for creating a copy.
     */
    public function duplicate($id)
    {
        if (auth()->user()->hasPermissionTo('task_create')) {
            $task = Task::where('id', $id)->first();
            if (auth()->user()->hasRole('admin')) {
                $role = 'admin';
                $projects = Project::where('status', '1')->where('is_completed', '0')->orderBy('name', 'asc')->get();
            } else {
                $role = 'manager';
                $projects = [];
                $projectManagers = ProjectManager::where('manager_id', auth()->user()->id)->get();
                foreach ($projectManagers as $key => $projectManager) {
                    $project = Project::where('id', $projectManager->project_id)->where('is_completed', 0)->where('status', '1')->first();
                    if ($project) {
                        $projects[] = $project;
                    }
                }
                $projects = collect($projects)->sortBy('name');
            }
            $taskAllEmployees = TaskEmployee::where('task_id', $task->id)->get();
            if ($taskAllEmployees) {
                $taskEmployees = $taskAllEmployees;
            } else {
                $taskEmployees = [];
            }
            $employees = Employee::working()->orderBy('fname', 'asc')->get();
            $types = Dropdown::where('key', 'task_type')->where('status', '1')->get();
            $priorities = Dropdown::where('key', 'task_priority')->where('status', '1')->get();

            return compact('projects', 'types', 'priorities', 'role', 'task', 'employees', 'taskEmployees');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Lists milestones available on the selected project.
     */
    public function fetchMilestone(Request $request)
    {
        $milestones = Milestone::where('project_id', $request->id)->orderBy('end_date', 'asc')->get();

        return response()->json(['data' => $milestones]);
    }

    /**
     * Builds the task MIS report with employee assignments grouped by deadline and status.
     */
    public function misReport()
    {
        $date = Carbon::now()->addDays(7)->format('Y-m-d');
        $employeeTasks = TaskEmployee::whereDate('deadline', '>', $date)->orderBy('deadline', 'asc')->get();
        $employees = Employee::working()->get();
        $selectedStatus = 'all';

        return compact('employeeTasks', 'employees', 'date', 'selectedStatus');
    }

    /**
     * Returns the task MIS results for the selected employee and status.
     */
    public function misReportFilter(Request $request)
    {
        $date = $request->date;
        $employee = $request->employee_id;
        $selectedEmployee = $employee;
        $selectedStatus = $request->status;
        if ($selectedStatus == 'queued') {
            $status = '0';
        } elseif ($selectedStatus == 'in-progress') {
            $status = '1';
        } elseif ($selectedStatus == 'completed') {
            $status = '2';
        } else {
            $status = null;
        }
        if ($employee && $date && ($status == '0' || $status && $status != null)) {
            $employeeTasks = TaskEmployee::where('user_id', $employee)->where('status', $status)->whereDate('deadline', '>', $date)->orderBy('deadline', 'asc')->get();
        } elseif ($employee && $date) {
            $employeeTasks = TaskEmployee::where('user_id', $employee)->whereDate('deadline', '>', $date)->orderBy('deadline', 'asc')->get();
        } elseif ($date && ($status == '0' || $status && $status != null)) {
            $employeeTasks = TaskEmployee::where('status', $status)->whereDate('deadline', '>', $date)->orderBy('deadline', 'asc')->get();
        } elseif ($employee && ($status == '0' || $status && $status != null)) {
            $employeeTasks = TaskEmployee::where('status', $status)->where('user_id', $employee)->orderBy('deadline', 'asc')->get();
        } elseif ($date) {
            $employeeTasks = TaskEmployee::whereDate('deadline', '>', $date)->orderBy('deadline', 'asc')->get();
        } elseif ($employee) {
            $employeeTasks = TaskEmployee::where('user_id', $employee)->orderBy('deadline', 'asc')->get();
        } elseif ($status) {
            $employeeTasks = TaskEmployee::where('status', $status)->orderBy('deadline', 'asc')->get();
        } else {
            $date = Carbon::now()->addDays(7)->format('Y-m-d');
            $employeeTasks = TaskEmployee::whereDate('deadline', '>', $date)->orderBy('deadline', 'asc')->get();
        }
        $employees = Employee::working()->get();
        $projects = Project::where('status', 1)->where('is_completed', '0')->orderBy('name', 'asc')->get();

        return compact('employeeTasks', 'employees', 'date', 'selectedEmployee', 'selectedStatus');
    }

    /**
     * Exports the employee task MIS results using the submitted filters.
     */
    public function misReportExport(Request $request)
    {
        if (auth()->user()->hasPermissionTo('mis_report_export')) {
            $date = $request->date;
            $employee = $request->employee_id;
            $selectedStatus = $request->status;
            if ($selectedStatus == 'all') {
                $status = null;
            } elseif ($selectedStatus == 'in-progress') {
                $status = 1;
            } elseif ($selectedStatus == 'completed') {
                $status = 2;
            } else {
                $status = 0;
            }
            if ($employee && $date && $status) {
                $employeeTasks = TaskEmployee::where('user_id', $employee)->where('status', $status)->whereDate('deadline', '>', $date)->orderBy('deadline', 'asc')->get();
            } elseif ($employee && $date) {
                $employeeTasks = TaskEmployee::where('user_id', $employee)->whereDate('deadline', '>', $date)->orderBy('deadline', 'asc')->get();
            } elseif ($date && $status) {
                $employeeTasks = TaskEmployee::where('status', $status)->whereDate('deadline', '>', $date)->orderBy('deadline', 'asc')->get();
            } elseif ($employee && $status) {
                $employeeTasks = TaskEmployee::where('status', $status)->where('user_id', $employee)->orderBy('deadline', 'asc')->get();
            } elseif ($date) {
                $employeeTasks = TaskEmployee::whereDate('deadline', '>', $date)->orderBy('deadline', 'asc')->get();
            } elseif ($employee) {
                $employeeTasks = TaskEmployee::where('user_id', $employee)->orderBy('deadline', 'asc')->get();
            } elseif ($status) {
                $employeeTasks = TaskEmployee::where('status', $status)->orderBy('deadline', 'asc')->get();
            } else {
                $date = Carbon::now()->addDays(7)->format('Y-m-d');
                $employeeTasks = TaskEmployee::whereDate('deadline', '>', $date)->orderBy('deadline', 'asc')->get();
            }

            return Excel::download(new TaskMISExport($employeeTasks), 'taskMISReport.xlsx');
        } else {
            return response()->json(['error' => 'Unauthorised Access']);
        }
    }

    /**
     * Loads the subtasks and candidate parent tasks for the task screen.
     */
    public function subTasksView()
    {
        $allTasks = Task::whereIn('status', [config('variable.task_in_progress_status_id'), config('variable.task_default_status_id'), config('variable.task_reopened_status_id')])->orderBy('created_at', 'desc')->get();
        $openTasks = [];
        if (auth()->user()->hasPermissionTo('poa_create')) {
            foreach ($allTasks as $task) {
                if ($task->project) {
                    if ($task->project->projectManagers) {
                        foreach ($task->project->projectManagers as $manager) {
                            if ($manager->manager_id == auth()->user()->id) {
                                $openTasks[] = TaskEmployee::where('task_id', $task->id)->whereIn('status', ['0', '2'])->orderBy('deadline', 'asc')->get();
                            }
                        }
                    }
                }
            }
            $allOpenTasks = [];
            foreach ($openTasks as $tasks) {
                foreach ($tasks as $task) {
                    $allOpenTasks[] = $task;
                }
            }
            $allOpenTasks = collect($allOpenTasks)->sortBy('deadline');
        } else {
            $allOpenTasks = TaskEmployee::whereIn('status', ['0', '2'])->orderBy('deadline', 'asc')->get();
        }

        return compact('allOpenTasks');
    }

    /**
     * Adds completion and progress percentages based on the status of each task's employee assignments.
     */
    private function addTaskProgress($tasks): void
    {
        $tasks->loadMissing('taskEmployees');
        foreach ($tasks as $task) {
            $assignments = $task->taskEmployees;
            $total = $assignments->count();
            $completed = $assignments->where('status', 1)->count();
            $inProgress = $assignments->where('status', 2)->count();
            $task->completion_percent = $total ? round($completed / $total * 100, 2) : 0;
            $task->progress_percent = $total ? $task->completion_percent + round($inProgress / $total * 25, 2) : 0;
        }
    }
}
