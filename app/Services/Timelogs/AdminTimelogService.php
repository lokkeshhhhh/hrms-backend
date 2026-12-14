<?php

namespace App\Services\Timelogs;

use App\Exports\TimelogsExport;
use App\Models\Employee;
use App\Models\Project;
use App\Models\ProjectEmployee;
use App\Models\Task;
use App\Models\TaskEmployee;
use App\Models\Timelog;
use App\Models\TimelogActionRemark;
use App\Models\TimelogRequest;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class AdminTimelogService
{
    /**
     * Lists time logs for administrative review and totals the records in each approval status.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('timelog_read_all')) {
            $threeMonthsBackDate = Carbon::now()->subMonthsNoOverflow(3);
            $projects = Project::where('status', 1)->orderBy('name', 'asc')->get();
            $employees = Employee::working()->orderBy('fname', 'asc')->get();
            $start = Carbon::now()->subDays(7)->format('Y-m-d');
            $end = Carbon::now()->format('Y-m-d');
            $role = auth()->user()->roles->first()->name;
            $timelogs = Timelog::whereBetween('date', [$start, $end])->orderBy('date', 'desc')->orderBy('start_time', 'desc')->get();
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
     * Loads projects and employees for a new administrative time log.
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('timelog_create_all')) {
            $employees = Employee::working()->orderBy('fname', 'asc')->get();
            $projects = Project::where('status', '1')->where('is_completed', '0')->orderBy('name', 'asc')->get();

            return compact('projects', 'employees');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Records time against the employee and project task.
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('timelog_create_all')) {
            $request->validate(['start_time' => 'date_format:H:i', 'end_time' => 'date_format:H:i|after:start_time']);
            if ($request->employees) {
                foreach ($request->employees as $employee) {
                    $userLogs = Timelog::where('user_id', $employee)->where('date', $request->date)->orderBy('date')->get();
                    $counts = count($userLogs);
                    $flag = 0;
                    if ($counts) {
                        foreach ($userLogs as $userLog) {
                            if ($userLog->start_time > $request->start_time && $userLog->start_time > $request->end_time) {
                                $flag += 1;
                            } elseif ($userLog->end_time < $request->end_time && $userLog->end_time < $request->start_time) {
                                $flag += 1;
                            } else {
                                $flag = 0;
                            }
                        }
                    }
                    if ($flag == $counts) {
                        // Check if Task being saved has already been marked as completed.
                        if ($request->task_id) {
                            $task = Task::findOrFail($request->task_id);
                            if ($task->status == config('variable.task_completed_status_id')) {
                                return sendResponse('', 'Task already marked as completed.', 400);
                            }
                        }
                        $timelog = new Timelog;
                        $startTime = Carbon::parse($request->start_time);
                        $endTime = Carbon::parse($request->end_time);
                        $difference = $endTime->diffInMinutes($startTime, true);
                        if ($difference <= 240) {
                            if ($request->start_time < $request->end_time) {
                                $timelog->user_id = $employee;
                                $timelog->project_id = $request->project_id;
                                $timelog->start_time = $request->start_time;
                                $timelog->end_time = $request->end_time;
                                $timelog->meeting_type = $request->meeting_type;
                                $timelog->task_id = $request->task_id;
                                $timelog->sub_task_id = $request->sub_task_id;
                                if ($request->date) {
                                    $timelog->date = $request->date;
                                } else {
                                    $timelog->date = Carbon::today()->toDateString();
                                }
                                $timelog->memo = $request->memo;
                                if ($timelog->save()) {
                                    return sendResponse('', 'Timelog Saved Successfully.', 201);
                                    // return redirect()->route('admin.timelog.index')->with('message', "Timelog Created Successfully.");
                                } else {
                                    return sendResponse('', 'An error occurred. Please try again.', 400);
                                    // return redirect()->route('admin.timelog.index')->with('error', "An error occurred. Please try again.");
                                }
                            } else {
                                return sendResponse('', 'Start time must be less than the end time.', 400);
                                // return redirect()->route('admin.timelog.create')->withInput()->with('error', "Start time must be less than the end time.");
                            }
                        } else {
                            return sendResponse('', "Can't create timelog greater than 4 hours. Check again.", 400);
                            // return redirect()->route('admin.timelog.create')->withInput()->with('error', "Can't create timelog greater than 4 hours. Check again.");
                        }
                    } else {
                        return sendResponse('', 'Timelog for this time period already exists. Check again.', 400);
                        // return redirect()->route('admin.timelog.create')->withInput()->with('error', "Timelog for this time period already exists. Check again.");
                    }
                }
            }
        } else {
            return sendResponse('', 'Unauthorised Access.', 401);
            // return back()->with('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads the time log with its selectable employee, project, and task records.
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('timelog_update_all')) {
            $role = auth()->user()->roles->first()->name;
            $timelog = Timelog::where('id', $id)->first();
            if ($timelog) {
                $employees = Employee::working()->orderBy('fname', 'asc')->get();
                $projectEmployees = ProjectEmployee::where('employee_id', $timelog->employee->id)->get();
                if (count($projectEmployees) > 0) {
                    foreach ($projectEmployees as $key => $projectEmployee) {
                        $projects[] = Project::where('id', $projectEmployee->project_id)->first();
                    }
                } else {
                    $projects = [];
                }
                $employeeTasks = TaskEmployee::where('user_id', $timelog->user_id)->where('status', '2')->get();
                $tasks = [];
                foreach ($employeeTasks as $task) {
                    $employeeTask = Task::where('id', $task->task_id)->where('project_id', $timelog->project_id)->whereIn('status', [config('variable.task_in_progress_status_id'), config('variable.task_default_status_id'), config('variable.task_reopened_status_id')])->get();
                    if ($employeeTask) {
                        foreach ($employeeTask as $task) {
                            $tasks[] = $task;
                        }
                    }
                }
            }

            return compact('timelog', 'employees', 'projects', 'role', 'tasks');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Updates the selected time log.
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('timelog_update_all')) {
            $timelog = Timelog::where('id', $id)->first();
            if ($timelog) {
                $startTime = Carbon::parse($request->start_time);
                $endTime = Carbon::parse($request->end_time);
                $difference = $endTime->diffInMinutes($startTime, true);
                if ($difference <= 240) {
                    if ($request->start_time < $request->end_time) {
                        $timelog->project_id = $request->project_id;
                        $timelog->start_time = $request->start_time;
                        $timelog->end_time = $request->end_time;
                        $timelog->meeting_type = $request->meeting_type;
                        $timelog->remarks = $request->remarks ?? '';
                        $timelog->task_id = $request->task_id;
                        $timelog->sub_task_id = $request->sub_task_id;
                        if ($request->date) {
                            $timelog->date = $request->date;
                        }
                        $timelog->memo = $request->memo;
                        if ($timelog->update()) {
                            return ApiPayload::result('message', 'Time Log Updated Successfully');
                        } else {
                            return ApiPayload::result('error', 'An error occurred. Please try again');
                        }
                    } else {
                        return ApiPayload::result('error', 'Start time must be less than the end time.');
                    }
                } else {
                    return ApiPayload::result('error', "Can't create timelog greater than 4 hours. Please check again.");
                }
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Lists eligible tasks for the project on the administrative time log form.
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
     * Loads time logs and filters for the administrative review screen.
     */
    public function viewTimeLog()
    {
        $type = 2;
        $projects = Project::where('status', 1)->orderBy('name', 'asc')->get();
        $employees = Employee::working()->orderBy('fname', 'asc')->get();
        $start = Carbon::now()->subDays(7)->format('Y-m-d');
        $end = Carbon::now()->format('Y-m-d');
        $timeLogDetails = Timelog::where('date', '>=', $start)->where('date', '<=', $end)->get()->groupBy('user_id', 'asc');

        return compact('timeLogDetails', 'employees', 'projects', 'type', 'start', 'end');
    }

    /**
     * Lists employee requests to record time outside their normal attendance.
     */
    public function requestLogs()
    {
        if (auth()->user()->hasPermissionTo('timelog_request_read_all')) {
            $role = auth()->user()->roles->first()->name;
            $timelogRequests = TimelogRequest::orderBy('date', 'desc')->orderBy('start_time', 'desc')->get();
            $resubmitCount = $timelogRequests->where('status', 3)->count();
            $pendingCount = $timelogRequests->where('status', 2)->count();
            $approvedCount = $timelogRequests->where('status', 1)->count();
            $rejectedCount = $timelogRequests->where('status', 0)->count();

            return compact('timelogRequests', 'role', 'pendingCount', 'resubmitCount', 'rejectedCount', 'approvedCount');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads a time log request with the employee, project, and task choices for editing.
     */
    public function editRequest($id)
    {
        if (auth()->user()->hasPermissionTo('timelog_request_update_all')) {
            $timelog = TimelogRequest::where('id', $id)->first();
            $employees = Employee::working()->orderBy('fname', 'asc')->get();
            $projects = [];
            $projectEmployees = ProjectEmployee::where('employee_id', $timelog->employee->id)->get();
            if (count($projectEmployees) > 0) {
                foreach ($projectEmployees as $key => $projectEmployee) {
                    $projects[] = Project::where('id', $projectEmployee->project_id)->first();
                }
            }
            $employeeTasks = TaskEmployee::where('user_id', $timelog->user_id)->where('status', '2')->get();
            $tasks = [];
            $allTasks = Task::where('project_id', $timelog->project_id)->whereIn('status', [config('variable.task_in_progress_status_id'), config('variable.task_default_status_id'), config('variable.task_reopened_status_id')])->get();
            foreach ($allTasks as $task) {
                $employeeTasks = TaskEmployee::where('task_id', $task->id)->where('user_id', $timelog->user_id)->where('status', '2')->with('task')->get();
                if ($employeeTasks) {
                    foreach ($employeeTasks as $employeeTask) {
                        $tasks[] = $employeeTask;
                    }
                }
            }

            return compact('timelog', 'employees', 'projects', 'tasks');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Saves administrative changes to a time log request.
     */
    public function updateRequest(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('timelog_request_update_all')) {
            $timelog = TimelogRequest::where('id', $id)->first();
            if ($timelog) {
                if ($request->start_time < $request->end_time) {
                    $timelog->project_id = $request->project_id;
                    $timelog->start_time = $request->start_time;
                    $timelog->end_time = $request->end_time;
                    $timelog->meeting_type = $request->meeting_type;
                    $timelog->date = $request->date;
                    $timelog->memo = $request->memo;
                    $timelog->task_id = $request->task_id;
                    $timelog->sub_task_id = $request->sub_task_id;
                    $timelog->status = 2;
                    if ($timelog->save()) {
                        return ApiPayload::result('message', 'Time Log Updated Successfully');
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
     * Updates the time log decision and records the review remarks.
     */
    public function changeStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('timelog_update_status')) {
            $timelog = Timelog::where('id', $request->id)->first();
            if ($timelog) {
                $timelog->remarks = $request->remarks;
                $timelog->status = $request->status;
                $remarks = '';
                if ($timelog->update()) {
                    if ($request->status == 1) {
                        $remarks = 'Approved';
                    } elseif ($request->status == 0) {
                        $remarks = 'Rejected';
                    } else {
                        $remarks = 'Resubmission Requested';
                    }
                    $newTimelogRecord = new TimelogActionRemark;
                    $newTimelogRecord->timelog_id = $timelog->id;
                    $newTimelogRecord->action_by = auth()->user()->id;
                    $newTimelogRecord->remarks = $remarks;
                    $newTimelogRecord->save();

                    return response()->json(['success' => 'Status changed successfully.']);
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
     * Returns the action history and reviewers for the selected time log.
     */
    public function fetchTimelogRecords(Request $request)
    {
        try {
            $timelogRecords = TimelogActionRemark::where('timelog_id', $request->id)->with('actionBy:id,name', 'timelog')->get();

            return response()->json(['timelogRecords' => $timelogRecords]);
        } catch (\Throwable $th) {
            return response()->json(['error' => 'An error occurred. Please try again.']);
        }
    }

    /**
     * Updates the request decision and creates the time log when applicable.
     */
    public function changeRequestStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('timelog_update_status')) {
            $timelogRequest = TimelogRequest::where('id', $request->id)->first();
            if ($timelogRequest) {
                $timelogRequest->remarks = $request->remarks;
                $timelogRequest->status = $request->status;
                if ($timelogRequest->update()) {
                    if ($timelogRequest->status == 1) {
                        $timelog = new Timelog;
                        $timelog->user_id = $timelogRequest->user_id;
                        $timelog->project_id = $timelogRequest->project_id;
                        $timelog->start_time = $timelogRequest->start_time;
                        $timelog->end_time = $timelogRequest->end_time;
                        $timelog->meeting_type = $timelogRequest->meeting_type;
                        $timelog->date = $timelogRequest->date;
                        $timelog->memo = $timelogRequest->memo;
                        $timelog->status = $timelogRequest->status;
                        $timelog->task_id = $timelogRequest->task_id;
                        $timelog->sub_task_id = $request->sub_task_id;
                        $timelog->save();
                    }

                    return response()->json(['success' => 'Status changed successfully.']);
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
     * Lists employees assigned to the selected time log project.
     */
    public function fetchProjectEmployees(Request $request)
    {
        $projectEmployees = ProjectEmployee::where('project_id', $request->id)->get();
        foreach ($projectEmployees as $projectEmployee) {
            $employees[] = Employee::where('id', $projectEmployee->employee_id)->first();
        }

        return response()->json(['data' => $employees], 200);
    }

    /**
     * Returns time logs for one project, ordered by date and start time.
     */
    public function fetchProjectTimelogs($id)
    {
        $projectTimelogs = Timelog::where('project_id', $id)->orderBy('date', 'desc')->orderBy('start_time', 'desc')->get();

        return $projectTimelogs;
    }

    /**
     * Returns time logs for one employee, ordered by date and start time.
     */
    public function fetchEmployeeTimelogs($id)
    {
        $employeeTimelogs = Timelog::where('user_id', $id)->orderBy('date', 'desc')->orderBy('start_time', 'desc')->get();

        return $employeeTimelogs;
    }

    /**
     * Returns the time logs within the selected dates.
     */
    public function fetchDateRangeTimelogs($start, $end)
    {
        $dateRangeTimelogs = Timelog::where('date', '>=', $start)->where('date', '<=', $end)->orderBy('date', 'desc')->orderBy('start_time', 'desc')->get();

        return $dateRangeTimelogs;
    }

    /**
     * Builds the administrative time log listing with the submitted filters.
     */
    public function filterLogs(Request $request)
    {
        $projects = Project::where('status', 1)->orderBy('name', 'asc')->get();
        $employees = Employee::working()->orderBy('fname', 'asc')->get();
        $start = $request->start_date;
        $end = $request->end_date;
        $projectId = $request->project;
        $employeeId = $request->employee;
        $type = $request->type;
        if ($type == 1) {
            if ($start != null && $end != null && $employeeId != null && $projectId != null) {
                $timeLogDetails = Timelog::where('project_id', $projectId)->where('user_id', $employeeId)->where('date', '>=', $start)->where('date', '<=', $end)->get()->groupBy('date', 'asc')->groupBy('user_id', 'asc');
            } elseif ($start != null && $end != null && $projectId != null) {
                $timeLogDetails = Timelog::where('project_id', $projectId)->where('date', '>=', $start)->where('date', '<=', $end)->get()->groupBy('date', 'asc')->groupBy('user_id', 'asc');
            } elseif ($start != null && $end != null && $employeeId != null) {
                $timeLogDetails = Timelog::where('user_id', $employeeId)->where('date', '>=', $start)->where('date', '<=', $end)->get()->groupBy('date', 'asc')->groupBy('user_id', 'asc');
            } elseif ($start != null && $end != null) {
                $timelog = $this->fetchDateRangeTimelogs($start, $end);
                $timeLogDetails = $timelog->groupBy('date', 'asc')->groupBy('user_id', 'asc');
            } elseif ($employeeId != null) {
                $timelog = $this->fetchEmployeeTimelogs($employeeId);
                $timeLogDetails = $timelog->groupBy('date', 'asc')->groupBy('user_id', 'asc');
            } elseif ($projectId != null) {
                $timelog = $this->fetchProjectTimelogs($projectId);
                $timeLogDetails = $timelog->groupBy('date', 'asc')->groupBy('user_id', 'asc');
            } else {
                $start = Carbon::now()->subDays(7)->format('Y-m-d');
                $end = Carbon::now()->format('Y-m-d');
                $timeLogDetails = Timelog::whereBetween('date', [$start, $end])->get()->groupBy('date', 'asc')->groupBy('user_id', 'asc');
            }
        } elseif ($start != null && $end != null && $employeeId != null && $projectId != null) {
            $timeLogDetails = Timelog::where('project_id', $projectId)->where('user_id', $employeeId)->where('date', '>=', $start)->where('date', '<=', $end)->get()->groupBy('user_id', 'asc');
        } elseif ($start != null && $end != null && $projectId != null) {
            $timeLogDetails = Timelog::where('project_id', $projectId)->where('date', '>=', $start)->where('date', '<=', $end)->get()->groupBy('user_id', 'asc');
        } elseif ($start != null && $end != null && $employeeId != null) {
            $timeLogDetails = Timelog::where('user_id', $employeeId)->where('date', '>=', $start)->where('date', '<=', $end)->get()->groupBy('user_id', 'asc');
        } elseif ($start != null && $end != null) {
            $timelogs = $this->fetchDateRangeTimelogs($start, $end);
            $timeLogDetails = $timelogs->groupBy('user_id', 'asc');
        } elseif ($employeeId != null) {
            $timelogs = $this->fetchEmployeeTimelogs($employeeId);
            $timeLogDetails = $timelogs->groupBy('user_id', 'asc');
        } elseif ($projectId != null) {
            $timelogs = $this->fetchProjectTimelogs($projectId);
            $timeLogDetails = $timelogs->groupBy('user_id', 'asc');
        } else {
            $start = Carbon::now()->subDays(7);
            $end = Carbon::now();
            $type = 2;
            $timeLogDetails = Timelog::whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->get()->groupBy('user_id', 'asc');
        }

        return compact('timeLogDetails', 'employees', 'projects', 'start', 'end', 'projectId', 'employeeId', 'type');
    }

    /**
     * Filters the daily time log review by project, employee, and dates.
     */
    public function filterDailyLogs(Request $request)
    {
        $role = auth()->user()->roles->first()->name;
        $projects = Project::where('status', 1)->orderBy('name', 'asc')->get();
        $employees = Employee::working()->orderBy('fname', 'asc')->get();
        $start = $request->start_date;
        $end = $request->end_date;
        $projectId = $request->project;
        $employeeId = $request->employee;
        if ($start != null && $end != null && $employeeId != null && $projectId != null) {
            $timelogs = Timelog::where('project_id', $projectId)->where('user_id', $employeeId)->where('date', '>=', $start)->where('date', '<=', $end)->orderBy('date', 'desc')->orderBy('start_time', 'desc')->get();
        } elseif ($start != null && $end != null && $projectId != null) {
            $timelogs = Timelog::where('project_id', $projectId)->where('date', '>=', $start)->where('date', '<=', $end)->orderBy('date', 'desc')->orderBy('start_time', 'desc')->get();
        } elseif ($start != null && $end != null && $employeeId != null) {
            $timelogs = Timelog::where('user_id', $employeeId)->where('date', '>=', $start)->where('date', '<=', $end)->orderBy('date', 'desc')->orderBy('start_time', 'desc')->get();
        } elseif ($start != null && $end != null) {
            $timelogs = $this->fetchDateRangeTimelogs($start, $end);
        } elseif ($employeeId != null) {
            $timelogs = $this->fetchEmployeeTimelogs($employeeId);
        } elseif ($projectId != null) {
            $timelogs = $this->fetchProjectTimelogs($projectId);
        } else {
            $start = Carbon::now()->subDays(7)->format('Y-m-d');
            $end = Carbon::now()->format('Y-m-d');
            $timelogs = Timelog::where('date', '>=', $start)->where('date', '<=', $end)->orderBy('date', 'desc')->orderBy('start_time', 'desc')->get();
        }
        $resubmitCount = $timelogs->where('status', 3)->count();
        $pendingCount = $timelogs->where('status', 2)->count();
        $approvedCount = $timelogs->where('status', 1)->count();
        $rejectedCount = $timelogs->where('status', 0)->count();

        return compact('timelogs', 'employees', 'projects', 'start', 'end', 'projectId', 'employeeId', 'role', 'pendingCount', 'resubmitCount', 'rejectedCount', 'approvedCount');
    }

    /**
     * Exports time logs for the selected project, employee, and date range.
     */
    public function exportTimelog(Request $request)
    {
        if (auth()->user()->hasPermissionTo('timelog_export')) {
            $start = $request->start_date;
            $end = $request->end_date;
            $projectId = $request->project;
            $employeeId = $request->employee;
            if ($start != null && $end != null && $employeeId != null && $projectId != null) {
                $timelogs = Timelog::where('project_id', $projectId)->where('user_id', $employeeId)->where('date', '>=', $start)->where('date', '<=', $end)->orderBy('date', 'desc')->orderBy('start_time', 'desc')->get();
            } elseif ($start != null && $end != null && $projectId != null) {
                $timelogs = Timelog::where('project_id', $projectId)->where('date', '>=', $start)->where('date', '<=', $end)->orderBy('date', 'desc')->orderBy('start_time', 'desc')->get();
            } elseif ($start != null && $end != null && $employeeId != null) {
                $timelogs = Timelog::where('user_id', $employeeId)->where('date', '>=', $start)->where('date', '<=', $end)->orderBy('date', 'desc')->orderBy('start_time', 'desc')->get();
            } elseif ($start != null && $end != null) {
                $timelogs = $this->fetchDateRangeTimelogs($start, $end);
                $timelogs = $timelogs;
            } elseif ($employeeId != null) {
                $timelogs = $this->fetchEmployeeTimelogs($employeeId);
                $timelogs = $timelogs;
            } elseif ($projectId != null) {
                $timelogs = $this->fetchProjectTimelogs($projectId);
                $timelogs = $timelogs;
            } else {
                $start = Carbon::now()->subDays(7)->format('Y-m-d');
                $end = Carbon::now()->format('Y-m-d');
                $timelogs = Timelog::whereBetween('date', [$start, $end])->get();
            }

            return Excel::download(new TimelogsExport($timelogs), 'timelogs.xlsx');
        } else {
            return response()->json(['error' => 'Unauthorised Access']);
        }
    }

    /**
     * Removes the selected administrative time log.
     */
    public function destroy(int $id)
    {
        Timelog::findOrFail($id)->delete();

        return response()->noContent();
    }
}
