<?php

namespace App\Services\Project;

use App\Events\ActivityLog;
use App\Http\Requests\Project\ProjectRequest;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\ExpenseType;
use App\Models\Leave;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\ProjectEmployee;
use App\Models\ProjectExpense;
use App\Models\ProjectManager;
use App\Models\ProjectReport;
use App\Models\Supplier;
use App\Models\Task;
use App\Models\TaskEmployee;
use App\Models\Timelog;
use App\Models\TimelogRequest;
use App\Models\User;
use App\Support\ApiPayload;
use App\Support\WorkDuration;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ProjectService
{
    /**
     * Lists projects with the managers, employees, suppliers, expense types, and dates used for filtering.
     *
     * @return Response
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('project_read')) {
            $role = auth()->user()->roles->first()->name;
            $userId = auth()->user()->id;
            $projects = [];
            if (auth()->user()->hasrole('admin')) {
                $projects = Project::orderBy('name', 'asc')->get();
            } else {
                $employee = Employee::where('user_id', $userId)->first();
                $projectEmployees = ProjectEmployee::where('employee_id', $employee->id)->get();
                $projectManagers = ProjectManager::where('manager_id', auth()->user()->id)->get();
                foreach ($projectManagers as $key => $projectManager) {
                    $projects[$key] = Project::where('id', $projectManager->project_id)->first();
                }
                $projects = collect($projects)->sortBy('name');
            }
            $projectManagers = ProjectManager::where('is_sub_manager', '0')->with('User')->get()->sortBy('User.name')->unique('manager_id');
            $companies = Project::where('company_id', '!=', null)->with('company')->get()->sortBy('Company.company_name')->unique('company_id');
            $years = $months = [];
            for ($m = 1; $m <= 12; $m++) {
                $months[] = date('F', mktime(0, 0, 0, $m, 1, date('Y')));
            }
            for ($i = 0; $i < 5; $i++) {
                $years[] = Carbon::now()->subYear($i)->format('Y');
            }
            $employees = Employee::working()->orderby('fname', 'asc')->get();
            $types = ExpenseType::where('category_id', config('variable.project_expense_category_id'))->orderBy('name', 'asc')->get();
            $todayDate = Carbon::now()->format('Y-m-d');
            $vendors = Supplier::where('type', '2')->where('status', '1')->orderBy('name', 'asc')->get();

            return compact('projects', 'projectManagers', 'companies', 'months', 'years', 'vendors', 'employees', 'types', 'todayDate');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads employees, companies, and review intervals for a new project.
     *
     * @return Response
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('project_create')) {
            $employees = Employee::working()->get();
            $companies = Company::where('status', 1)->orderBy('company_name', 'desc')->get();
            $reviewDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

            return compact('employees', 'companies', 'reviewDays');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Creates a project with the submitted members and managers.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(ProjectRequest $request)
    {
        return DB::transaction(fn () => $this->storeProject($request));
    }

    /**
     * Checks for a duplicate project name and saves the project and its assignments.
     */
    private function storeProject(Request $request)
    {
        if (auth()->user()->hasPermissionTo('project_create')) {
            $project = Project::where('name', $request->name)->first();
            if ($project) {
                return ApiPayload::result('error', 'Project with same name already exists. Please check.');
            } else {
                $project = new Project;
                $project->project_id = 'PR'.strtoupper(bin2hex(random_bytes(3)));
                $project->name = $request->name;
                $project->description = $request->description;
                $project->company_id = $request->company_id;
                $project->owner_id = auth()->user()->id;
                $project->start_date = $request->start_date;
                $project->deadline = $request->deadline;
                $project->domain = $request->domain;
                $project->lead = $request->lead;
                $project->estimated_cost = $request->estimated_cost;
                $project->buffer_time = $request->buffer_time_duration.' '.$request->buffer_time_type;
                $project->review_day = $request->review_day;
                $project->mf_1 = $request->mf_1 ?? 1;
                $project->mf_2 = $request->mf_2 ?? 1;
                if ($project->save()) {
                    $employees = $request->input('employees', []);
                    $managers = $request->managers;
                    $subManagers = $request->sub_managers;
                    foreach ($employees as $employee) {
                        $projectEmployee = ProjectEmployee::where('employee_id', $employee)->where('project_id', $project->id)->first();
                        if (! $projectEmployee) {
                            $projectEmployees = new ProjectEmployee;
                            $projectEmployees->employee_id = $employee;
                            $projectEmployees->project_id = $project->id;
                            $projectEmployees->save();
                            $activity = ['message' => 'Project: '.$project->name.' has been assigned to you by '.auth()->user()->name.'.', 'type' => 'create', 'sender_id' => auth()->user()->id, 'receiver_id' => $projectEmployees->employee->user_id];
                            ActivityLog::dispatch($activity);
                        }
                    }
                    if ($managers) {
                        foreach ($managers as $manager) {
                            if ($manager != auth()->user()->id) {
                                $projectManager = new ProjectManager;
                                $projectManager->manager_id = $manager;
                                $projectManager->project_id = $project->id;
                                $projectManager->is_sub_manager = 0;
                                $projectManager->save();
                                $activity = ['message' => 'Project: '.$project->name.' has been assigned to you as manager by '.auth()->user()->name.'.', 'type' => 'create', 'sender_id' => auth()->user()->id, 'receiver_id' => $projectManager->manager_id];
                                ActivityLog::dispatch($activity);
                            }
                        }
                    }
                    if (auth()->user()->hasrole('manager')) {
                        $projectManager = new ProjectManager;
                        $projectManager->manager_id = auth()->user()->id;
                        $projectManager->project_id = $project->id;
                        $projectManager->is_sub_manager = 0;
                        $projectManager->save();
                    }
                    if ($subManagers) {
                        foreach ($subManagers as $subManager) {
                            $projectSubManager = new ProjectManager;
                            $projectSubManager->manager_id = $subManager;
                            $projectSubManager->project_id = $project->id;
                            $projectSubManager->is_sub_manager = 1;
                            $projectSubManager->save();
                            $activity = ['message' => 'Project: '.$project->name.' has been assigned to you as sub manager by '.auth()->user()->name.'.', 'type' => 'create', 'sender_id' => auth()->user()->id, 'receiver_id' => $projectSubManager->manager_id];
                            ActivityLog::dispatch($activity);
                        }
                    }

                    return ApiPayload::result('message', 'Project created successfully.');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns details for the selected project.
     *
     * @return Response
     */
    public function show(Project $project)
    {
        //
    }

    /**
     * Loads the project's current team, managers, and schedule values for editing.
     *
     * @param  Project  $project
     * @return Response
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('project_update')) {
            $employees = Employee::working()->orderBy('fname', 'asc')->get();
            $project = Project::where('id', $id)->first();
            $companies = Company::where('status', 1)->orderBy('company_name', 'desc')->get();
            $projectEmployees = ProjectEmployee::where('project_id', $project->id)->get();
            $projectManagers = ProjectManager::where('project_id', $project->id)->where('is_sub_manager', '0')->get();
            $projectSubManagers = ProjectManager::where('project_id', $project->id)->where('is_sub_manager', '1')->get();
            $bufferTime = explode(' ', $project->buffer_time);
            $reviewDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

            return compact('project', 'employees', 'projectEmployees', 'companies', 'projectManagers', 'projectSubManagers', 'bufferTime', 'reviewDays');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Saves project changes and updates its member and manager assignments.
     *
     * @param  Request  $request
     * @param  Project  $project
     * @return Response
     */
    public function update(ProjectRequest $request, $id)
    {
        return DB::transaction(fn () => $this->updateProject($request, $id));
    }

    /**
     * Persists project edits and reconciles the employee and manager assignments.
     */
    private function updateProject(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('project_update')) {
            $project = Project::where('id', $id)->first();
            if ($project) {
                $project->name = $request->name;
                $project->description = $request->description;
                $employees = $request->input('employees', []);
                $project->company_id = $request->company_id;
                $project->deadline = $request->deadline;
                $project->start_date = $request->start_date;
                $project->domain = $request->domain;
                $project->lead = $request->lead;
                $project->estimated_cost = $request->estimated_cost;
                $project->buffer_time = $request->buffer_time_duration.' '.$request->buffer_time_type;
                $project->review_day = $request->review_day;
                $managers = $request->managers;
                $subManagers = $request->sub_managers;
                $project->mf_1 = $request->mf_1 ?? 1;
                $project->mf_2 = $request->mf_2 ?? 1;
                if ($project->update()) {
                    $projectEmployees = ProjectEmployee::where('project_id', $project->id)->get();
                    foreach ($projectEmployees as $items) {
                        $items->delete();
                    }
                    foreach ($employees as $employee) {
                        $projectEmployees = new ProjectEmployee;
                        $projectEmployees->employee_id = $employee;
                        $projectEmployees->project_id = $project->id;
                        $projectEmployees->save();
                        $activity = ['message' => 'Project: '.$project->name.' has been updated and assigned to you by '.auth()->user()->name.'.', 'type' => 'update', 'sender_id' => auth()->user()->id, 'receiver_id' => $projectEmployees->employee->user_id];
                        ActivityLog::dispatch($activity);
                    }
                    ProjectManager::where('project_id', $project->id)->where('is_sub_manager', '0')->delete();
                    if ($managers) {
                        foreach ($managers as $manager) {
                            if ($manager != auth()->user()->id) {
                                $projectManager = new ProjectManager;
                                $projectManager->manager_id = $manager;
                                $projectManager->project_id = $project->id;
                                $projectManager->is_sub_manager = 0;
                                $projectManager->save();
                                $activity = ['message' => 'Project: '.$project->name.' has been updated and assigned to you as manager by '.auth()->user()->name.'.', 'type' => 'update', 'sender_id' => auth()->user()->id, 'receiver_id' => $projectManager->manager_id];
                                ActivityLog::dispatch($activity);
                            }
                        }
                    }
                    if (auth()->user()->hasrole('manager')) {
                        $projectManager = new ProjectManager;
                        $projectManager->manager_id = auth()->user()->id;
                        $projectManager->project_id = $project->id;
                        $projectManager->is_sub_manager = 0;
                        $projectManager->save();
                    }
                    ProjectManager::where('project_id', $project->id)->where('is_sub_manager', '1')->delete();
                    if ($subManagers) {
                        foreach ($subManagers as $subManager) {
                            $projectManager = new ProjectManager;
                            $projectManager->manager_id = $subManager;
                            $projectManager->project_id = $project->id;
                            $projectManager->is_sub_manager = 1;
                            $projectManager->save();
                            $activity = ['message' => 'Project: '.$project->name.' has been assigned to you as sub manager by '.auth()->user()->name.'.', 'type' => 'update', 'sender_id' => auth()->user()->id, 'receiver_id' => $projectManager->manager_id];
                            ActivityLog::dispatch($activity);
                        }
                    }

                    return ApiPayload::result('message', 'Project updated successfully.');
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
     * Removes the project and its employee assignments.
     *
     * @param  Project  $project
     * @return Response
     */
    public function destroy($id)
    {
        if (auth()->user()->hasPermissionTo('project_delete')) {
            $project = Project::where('id', $id)->first();
            if (count($project->Milestones)) {
                return ApiPayload::result('error', "This project is linked with milestones and can't be deleted. Please check and try again.");
            } elseif ($project->delete()) {
                $projectEmployees = ProjectEmployee::where('project_id', $id)->get();
                foreach ($projectEmployees as $item) {
                    $item->delete();
                }

                return ApiPayload::result('message', 'Project deleted successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Changes the project's availability and updates related task states when applicable.
     */
    public function toggleStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('project_update')) {
            $project = Project::where('id', $request->id)->first();
            if ($project) {
                if ($request->status == 0) {
                    $task = Task::where('project_id', $project->id)->whereIn('status', [config('variable.task_in_progress_status_id'), config('variable.task_default_status_id'), config('variable.task_reopened_status_id')])->first();
                    if ($task) {
                        return response()->json(['error' => 'One or more than one task for this project is not completed. Please check and try again.']);
                    } else {
                        $project->status = $request->status;
                        if ($project->update()) {
                            return response()->json(['success' => 'Status changed successfully.']);
                        } else {
                            return response()->json(['error' => 'An error occurred. Please try again.']);
                        }
                    }
                } else {
                    $project->status = $request->status;
                    if ($project->update()) {
                        return response()->json(['success' => 'Status changed successfully.']);
                    } else {
                        return response()->json(['error' => 'An error occurred. Please try again.']);
                    }
                }
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Changes whether the project automatically approves submitted time logs.
     */
    public function timelogToggle(Request $request)
    {
        if (auth()->user()->hasPermissionTo('project.timelog_approve_with_task')) {
            $project = Project::where('id', $request->id)->first();
            if ($project) {
                $project->auto_approve_task_tls = $request->status;
                if ($project->update()) {
                    return response()->json(['success' => 'Timelog auto approval status changed successfully.']);
                } else {
                    return response()->json(['error' => 'An error occurred. Please try again.']);
                }
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads a project's recorded and requested time logs for review.
     */
    public function timelog($id)
    {
        $authUser = auth()->user();
        if ($authUser->can('project_timelog')) {
            $project = Project::where('id', $id)->first();
            $timelogs = Timelog::where('project_id', $id);
            $requestTimelogs = TimelogRequest::where('project_id', $id);
            if (! $authUser->hasRole('admin')) {
                $timelogs->whereNot('user_id', $authUser->id);
                $requestTimelogs->whereNot('user_id', $authUser->id);
            }
            $timelogs = $timelogs->orderBy('date', 'desc')->get();
            $requestTimelogs = $requestTimelogs->orderBy('date', 'desc')->get();
            $timelogs = $timelogs->merge($requestTimelogs);
            $timelogs = collect($timelogs)->groupBy('user_id');
            $durationSeconds = WorkDuration::byStatus($timelogs);

            return compact('project', 'timelogs', 'durationSeconds');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Lists time logs submitted by the selected project member.
     */
    public function memberTimelogs($projectId, $employeeId)
    {
        if (auth()->user()->hasPermissionTo('project_timelog')) {
            $project = Project::where('id', $projectId)->first();
            $timelogs = Timelog::where('project_id', $projectId)->where('user_id', $employeeId)->with(['employee:id,user_id,fname,mname,lname', 'timelogActionRemarks:id,timelog_id,action_by,created_at' => ['actionBy:id,name']])->orderBy('date', 'desc')->get();
            $requestTimelogs = TimelogRequest::where('project_id', $projectId)->where('user_id', $employeeId)->orderBy('date', 'desc')->select('timelog_requests.*', 'user_id as request_user_id')->get();
            $timelogs = $timelogs->merge($requestTimelogs);
            $role = auth()->user()->roles->first()->name;
            $resubmitCount = $timelogs->where('status', 3)->count();
            $pendingCount = $timelogs->where('status', 2)->count();
            $approvedCount = $timelogs->where('status', 1)->count();
            $rejectedCount = $timelogs->where('status', 0)->count();

            return compact('project', 'timelogs', 'role', 'pendingCount', 'resubmitCount', 'approvedCount', 'rejectedCount');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Filters project expense records by the selected date range and reporting criteria.
     */
    public function filterProjectExpenses(Request $request)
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
        if ($start != null && $end != null) {
            $projectExpenses = ProjectExpense::whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->orderBy('date', 'desc')->get();
        } else {
            $start = Carbon::now()->subMonths(1);
            $end = Carbon::now();
            $projectExpenses = ProjectExpense::whereDate('date', '>=', $start)->whereDate('date', '<=', $end)->orderBy('date', 'desc')->get();
        }
        $project = Project::where('id', $request->projectId)->first();
        $start = Carbon::parse($start)->toDateString();
        $end = Carbon::parse($end)->toDateString();

        return compact('projectExpenses', 'start', 'end', 'project');
    }

    /**
     * Completes an active project after evaluating its unfinished tasks.
     */
    public function markComplete(Request $request)
    {
        if (auth()->user()->hasPermissionTo('project_update')) {
            /** @var Project|null */
            $project = Project::where('id', $request->id)->where('status', '1')->with('task', function (Builder $query) {
                $query->whereIn('status', [config('variable.task_in_progress_status_id'), config('variable.task_default_status_id'), config('variable.task_reopened_status_id')]);
            })->first();
            if (is_null($project)) {
                return response()->json(['error ' => 'Project not found, please check & retry.']);
            }
            $incompleteTasksCount = $project->task->count();
            if ($request->force_complete_tasks == 0 && $incompleteTasksCount > 0) {
                return response()->json(['warning' => 'One or more task(s) under this project have not been completed yet. All tasks will be marked as completed, would you like to proceed?']);
            } else {
                $project->is_completed = 1;
                if ($request->force_complete_tasks == 1 && $incompleteTasksCount > 0) {
                    $this->markTasksAsCompleted($project->task);
                }
                if ($project->save()) {
                    return response()->json(['success' => 'Project marked as completed successfully.']);
                } else {
                    return response()->json(['error' => 'Status changed successfully']);
                }
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Updates the project tasks closed during project completion.
     */
    private function markTasksAsCompleted($tasks)
    {
        foreach ($tasks as $task) {
            $task->status = config('variable.task_completed_status_id');
            $task->save();
        }
    }

    /**
     * Loads a project's tasks and their recorded time for the project tasks view.
     */
    public function tasks($id)
    {
        if (auth()->user()->hasPermissionTo('project_task')) {
            $project = Project::where('id', $id)->select('id', 'name')->first();
            $tasks = Task::where('project_id', $id)->get();
            $totalConsumedTime = [];
            foreach ($tasks as $task) {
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

            return compact('tasks', 'project', 'totalConsumedTime');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads the project and available weekly periods for a new report.
     */
    public function createReport($id)
    {
        $weekStartDates = [];
        $weekEndDates = [];
        for ($i = 0; $i < 5; $i++) {
            $now = Carbon::now()->subWeek($i);
            $weekStartDates[] = $now->startOfWeek()->format('Y-m-d');
            $weekEndDates[] = $now->endOfWeek()->format('Y-m-d');
        }
        $project = Project::where('id', $id)->first();

        return compact('project', 'weekStartDates', 'weekEndDates');
    }

    /**
     * Persists the submitted report for the selected project and week.
     */
    public function generateReport(Request $request)
    {
        $projectReport = new ProjectReport;
        $projectReport->description = $request->description;
        $projectReport->generated_by = auth()->user()->id;
        $projectReport->project_id = $request->id;
        $projectReport->from_date = $request->from_date;
        $projectReport->to_date = $request->to_date;
        if ($projectReport->save()) {
            return ApiPayload::result('message', 'Report Generated Successfully.');
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Lists weekly reports already recorded for one project.
     */
    public function reports($id)
    {
        $weekStartDates = [];
        $weekEndDates = [];
        for ($i = 0; $i < 5; $i++) {
            $now = Carbon::now()->subWeek($i);
            $weekStartDates[] = $now->startOfWeek()->format('Y-m-d');
            $weekEndDates[] = $now->endOfWeek()->format('Y-m-d');
        }
        $project = Project::where('id', $id)->first();
        if ($project) {
            $projectReports = ProjectReport::where('project_id', $id)->orderBy('from_date', 'desc')->get();

            return compact('projectReports', 'project', 'weekStartDates', 'weekEndDates');
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Builds the cross-project report listing with project and week filters.
     */
    public function projectReport()
    {
        if (auth()->user()->hasPermissionTo('project_report_read')) {
            $weekStartDates = [];
            $weekEndDates = [];
            for ($i = 0; $i < 5; $i++) {
                $now = Carbon::now()->subWeek($i);
                $weekStartDates[] = $now->startOfWeek()->format('Y-m-d');
                $weekEndDates[] = $now->endOfWeek()->format('Y-m-d');
            }
            if (auth()->user()->hasRole('admin')) {
                $projectReports[] = ProjectReport::orderBy('created_at', 'desc')->get();
                $projects = Project::where('status', '1')->orderBy('name', 'asc')->get();
            } else {
                $assignedProjects = ProjectManager::where('manager_id', auth()->user()->id)->get()->unique('project_id');
                foreach ($assignedProjects as $project) {
                    $item = Project::where('status', '1')->where('id', $project->project_id)->first();
                    if ($item) {
                        $projects[] = $item;
                    }
                    $projectReports[] = ProjectReport::where('project_id', $project->project_id)->orderBy('created_at', 'desc')->get();
                }
                collect($projects)->sortBy('name');
            }

            return compact('projectReports', 'weekStartDates', 'weekEndDates', 'projects');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Renders the stored project report as a downloadable PDF.
     */
    public function downloadReport($id)
    {
        if (auth()->user()->hasPermissionTo('project_report_download')) {
            $projectReport = ProjectReport::where('id', $id)->first();
            // Generate PDF using snappy
            $pdf = PDF::loadView('backend.project.pdf', compact('projectReport'));
            // Set filename
            $filename = 'Project-'.ucfirst(str_replace(' ', '-', $projectReport->project->name)).'-Report.pdf';

            // stream the PDF in the browser
            return response($pdf->output(), 200)->header('Content-Type', 'application/pdf')->header('Content-Disposition', 'inline; filename='.$filename);
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads the selected project report and eligible week ranges for editing.
     */
    public function editReport($id)
    {
        if (auth()->user()->hasPermissionTo('project_report_update')) {
            $weekStartDates = [];
            $weekEndDates = [];
            for ($i = 0; $i < 5; $i++) {
                $now = Carbon::now()->subWeek($i);
                $weekStartDates[] = $now->startOfWeek()->format('Y-m-d');
                $weekEndDates[] = $now->endOfWeek()->format('Y-m-d');
            }
            $projectReport = ProjectReport::where('id', $id)->first();

            return compact('projectReport', 'weekStartDates', 'weekEndDates');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Saves changes to an existing project report.
     */
    public function updateReport(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('project_report_update')) {
            $projectReport = ProjectReport::where('id', $id)->first();
            if ($projectReport) {
                $projectReport->description = $request->description;
                if ($projectReport->update()) {
                    return ApiPayload::result('message', 'Report Updated Successfully.');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Removes the selected project report.
     */
    public function deleteReport($id)
    {
        if (auth()->user()->hasPermissionTo('project_report_delete')) {
            $projectReport = ProjectReport::where('id', $id)->first();
            if ($projectReport) {
                if ($projectReport->delete()) {
                    return ApiPayload::result('message', 'Report Deleted Successfully.');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Updates the approval status of the selected report.
     */
    public function projectReportApprove(Request $request)
    {
        if (auth()->user()->hasPermissionTo('project_report_approve')) {
            $projectReport = ProjectReport::where('id', $request->id)->first();
            if ($projectReport) {
                $projectReport->status = $request->status;
                $projectReport->approved_by = auth()->user()->id;
                if ($projectReport->update()) {
                    return response()->json(['success' => 'Report approved successfully.']);
                } else {
                    return response()->json(['error' => 'An error occurred. Please try again.']);
                }
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Lists the project's milestones using the caller's visibility rules.
     */
    public function milestone($id)
    {
        if (auth()->user()->hasPermissionTo('project_milestone_read')) {
            if (auth()->user()->hasRole('admin')) {
                $milestones = Milestone::where('project_id', $id)->orderBy('end_date', 'asc')->get();
            } else {
                $milestones = Milestone::where('created_by', auth()->user()->id)->where('project_id', $id)->orderBy('end_date', 'asc')->get();
            }
            $project = Project::where('id', $id)->first();

            return compact('milestones', 'project');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Calculates the project status totals used in reporting.
     */
    public function report()
    {
        if (auth()->user()->hasPermissionTo('project_analytics_read')) {
            $activeProjects = Project::where('status', '1')->where('is_completed', '0')->count();
            $completedProjects = Project::where('is_completed', '1')->count();
            $inActiveProjects = Project::where('status', '0')->count();
            $lateProjects = Project::whereDate('deadline', '>', Carbon::now())->orderBy('deadline', 'asc')->get();
            $projectManagerChart = [];
            $managers = [];
            $users = User::whereHas('roles', function ($q) {
                $q->where('name', 'manager');
            })->get();
            foreach ($users as $user) {
                $manager = Employee::where('user_id', $user->id)->orderBy('fname', 'asc')->first();
                if ($manager) {
                    $managers[] = $manager;
                }
            }
            foreach ($managers as $manager) {
                $count = 0;
                $projectManagers = ProjectManager::where('manager_id', $manager->user_id)->where('is_sub_manager', '0')->get();
                foreach ($projectManagers as $key => $projectManager) {
                    if ($projectManager->project) {
                        if ($projectManager->project->status == 1 && $projectManager->project->is_completed == 0) {
                            $count++;
                        }
                    }
                }
                $projectManagerChart[$manager->fullName] = $count;
            }
            $upcomingMilestoneDeadlines = Milestone::whereBetween('end_date', [Carbon::now(), Carbon::now()->addDays(14)])->whereIn('status', ['0', '2'])->orderBy('end_date', 'asc')->get();
            $projectForReview = Project::where('status', '1')->where('is_completed', '0')->where('review_day', Carbon::now()->format('l'))->get();

            return compact('activeProjects', 'completedProjects', 'lateProjects', 'projectManagerChart', 'upcomingMilestoneDeadlines', 'inActiveProjects', 'projectForReview');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns projects matching the submitted reporting filters.
     */
    public function filterProjects(Request $request)
    {
        if (auth()->user()->hasPermissionTo('project_read')) {
            $projectManagers = ProjectManager::where('is_sub_manager', '0')->with('User')->get()->unique('manager_id');
            $companies = Project::where('company_id', '!=', null)->with('company')->get()->unique('company_id');
            $role = auth()->user()->roles->first()->name;
            $userId = auth()->user()->id;
            $projects = [];
            $companyId = $request->company_id;
            $managerId = $request->manager_id;
            if ($managerId && $companyId) {
                $managers = ProjectManager::where('manager_id', $managerId)->get();
                foreach ($managers as $key => $projectManager) {
                    $projects[$key] = Project::where('id', $projectManager->project_id)->where('company_id', $companyId)->first();
                }
            } elseif ($managerId) {
                $managers = ProjectManager::where('manager_id', $managerId)->get();
                foreach ($managers as $key => $projectManager) {
                    $projects[$key] = Project::where('id', $projectManager->project_id)->first();
                }
            } elseif ($companyId) {
                $projects = Project::where('company_id', $companyId)->get();
            } else {
                $projects = Project::all();
            }
            $years = $months = [];
            for ($m = 1; $m <= 12; $m++) {
                $months[] = date('F', mktime(0, 0, 0, $m, 1, date('Y')));
            }
            for ($i = 0; $i < 5; $i++) {
                $years[] = Carbon::now()->subYear($i)->format('Y');
            }
            $employees = Employee::working()->orderby('fname', 'asc')->get();
            $types = ExpenseType::where('category_id', config('variable.project_expense_category_id'))->orderBy('name', 'asc')->get();
            $todayDate = Carbon::now()->format('Y-m-d');
            $vendors = Supplier::where('type', '2')->where('status', '1')->orderBy('name', 'asc')->get();

            return compact('projects', 'projectManagers', 'companies', 'companyId', 'managerId', 'months', 'years', 'employees', 'types', 'todayDate', 'vendors');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns task time logs grouped by their approval status.
     */
    public function taskTimelogs(Request $request)
    {
        $project = Project::where('id', $request->project_id)->first();
        $task = Task::where('id', $request->task_id)->first();
        if (auth()->user()->hasPermissionTo('project_timelog')) {
            $pendingTimelogs = $this->pendingTimelogs($request->task_id, $request->project_id)[0];
            $pendingCount = $this->pendingTimelogs($request->task_id, $request->project_id)[1];
            $approvedTimelogs = $this->approvedTimelogs($request->task_id, $request->project_id)[0];
            $approvedCount = $this->approvedTimelogs($request->task_id, $request->project_id)[1];
            $rejectedTimelogs = $this->rejectedTimelogs($request->task_id, $request->project_id)[0];
            $rejectedCount = $this->rejectedTimelogs($request->task_id, $request->project_id)[1];
            $resubmitTimelogs = $this->resubmitTimelogs($request->task_id, $request->project_id)[0];
            $resubmitCount = $this->resubmitTimelogs($request->task_id, $request->project_id)[1];

            return response(['pendingTimelogs' => $pendingTimelogs, 'approvedTimelogs' => $approvedTimelogs, 'rejectedTimelogs' => $rejectedTimelogs, 'resubmitTimelogs' => $resubmitTimelogs, 'task' => $task, 'pendingCount' => $pendingCount, 'approvedCount' => $approvedCount, 'rejectedCount' => $rejectedCount, 'resubmitCount' => $resubmitCount], 200);
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns pending time logs for the selected task and project.
     */
    public function pendingTimelogs($taskId, $projectId)
    {
        $authUser = auth()->user();
        $timelogs = Timelog::where('project_id', $projectId)->where('task_id', $taskId)->where('status', '2');
        if (! $authUser->hasRole('admin')) {
            $timelogs->whereNot('user_id', $authUser->id);
        }
        $timelogs = $timelogs->get();
        $pendingCount = $timelogs->count();
        $item = '';
        $data = [];
        foreach ($timelogs as $key => $timelog) {
            $totalDuration = 0;
            $startTime = Carbon::parse($timelog->start_time);
            $endTime = Carbon::parse($timelog->end_time);
            $totalDuration = $endTime->diff($startTime)->format('%H H %I').' M';
            $item = '<tr class="nk-tb-item">
            <td class="nk-tb-col tb-col-md">'.++$key.'</td>
            <td class="nk-tb-col tb-col-md">'.$timelog->user->name.'</td>
            <td class="nk-tb-col tb-col-md">'.Carbon::parse($timelog->date)->format('d-m-Y').'</td>
            <td class="nk-tb-col tb-col-md">'.Carbon::parse($timelog->start_time)->format('H:i').'-'.Carbon::parse($timelog->end_time)->format('H:i').'</td>
            <td class="nk-tb-col">'.$totalDuration.'</td>
            <td class="nk-tb-col tb-col-md">'.$timelog->memo.'<br /><b>Task</b> : '.$timelog->task->name.'<br />Remarks : '.$timelog->remarks.'</td>
            <td class="nk-tb-col tb-col-md status"><span class="badge badge-warning">Pending</span></span></td>
            <td class="nk-tb-col action">
                <ul class="nk-tb-actions p-0 actions">
                <li class="nk-tb-action"><a class="btn btn-trigger btn-icon text-success approve" data-placement="top" data-id="'.$timelog->id.'" title="Approve" id="approve"><em class="icon ni ni-check"></em></a></li>
                <li class="nk-tb-action"><a class="btn btn-trigger btn-icon text-danger reject" data-placement="top" title="Reject" data-id="'.$timelog->id.'" data-toggle="modal" data-target="#reasonForRejectionModal"><em class="icon ni ni-cross"></em></a></li>
                <li class="nk-tb-action"><a class="btn btn-trigger btn-icon text-dark resubmit" data-placement="top" title="Resubmit" data-id="'.$timelog->id.'" data-toggle="modal" data-target="#reasonForResubmissionModal"><em class="icon ni ni-undo"></em></a></li>
            </ul>
            </td>
        </tr>';
            $data[$key] = $item;
        }
        $array = [implode('', $data), $pendingCount];

        return $array;
    }

    /**
     * Returns approved time logs for the selected task and project.
     */
    public function approvedTimelogs($taskId, $projectId)
    {
        $authUser = auth()->user();
        $timelogs = Timelog::where('project_id', $projectId)->where('task_id', $taskId)->where('status', '1');
        if (! $authUser->hasRole('admin')) {
            $timelogs->whereNot('user_id', $authUser->id);
        }
        $approvedCount = $timelogs->count();
        $timelogs = $timelogs->get();
        $item = '';
        $data = [];
        foreach ($timelogs as $key => $timelog) {
            $totalDuration = 0;
            $startTime = Carbon::parse($timelog->start_time);
            $endTime = Carbon::parse($timelog->end_time);
            $totalDuration = $endTime->diff($startTime)->format('%H H %I').' M';
            $actionBy = $timelog->timelogActionRemarks ? '<br /><a href="javascript:void(0)" class="btn-icon text-info action-by" data-id="'.$timelog->id.'">All Actions<em class="icon ni ni-file-docs align-middle"></em></a>' : '';
            $item = '<tr class="nk-tb-item">
            <td class="nk-tb-col tb-col-md">'.++$key.'</td>
            <td class="nk-tb-col tb-col-md">'.$timelog->user->name.'</td>
            <td class="nk-tb-col tb-col-md">'.Carbon::parse($timelog->date)->format('d-m-Y').'</td>
            <td class="nk-tb-col tb-col-md">'.Carbon::parse($timelog->start_time)->format('H:i').'-'.Carbon::parse($timelog->end_time)->format('H:i').'</td>
            <td class="nk-tb-col">'.$totalDuration.'</td>
            <td class="nk-tb-col tb-col-md">'.$timelog->memo.'<br /><b>Task</b> : '.$timelog->task->name.'<br />Remarks : '.$timelog->remarks.$actionBy.'</td>
            <td class="nk-tb-col tb-col-md status"><span class="badge badge-success">Approved</span></span></td>
            <td class="nk-tb-col action">
                <ul class="nk-tb-actions p-0 actions">
                <li class="nk-tb-action"><a class="btn btn-trigger btn-icon text-danger reject" data-placement="top" title="Reject" data-id="'.$timelog->id.'" data-toggle="modal" data-target="#reasonForRejectionModal"><em class="icon ni ni-cross"></em></a></li>
                <li class="nk-tb-action"><a class="btn btn-trigger btn-icon text-dark resubmit" data-placement="top" title="Resubmit" data-id="'.$timelog->id.'" data-toggle="modal" data-target="#reasonForResubmissionModal"><em class="icon ni ni-undo"></em></a></li>
            </ul>
            </td>
            </tr>';
            $data[$key] = $item;
        }
        $array = [implode('', $data), $approvedCount];

        return $array;
    }

    /**
     * Returns rejected time logs for the selected task and project.
     */
    public function rejectedTimelogs($taskId, $projectId)
    {
        $authUser = auth()->user();
        $timelogs = Timelog::where('project_id', $projectId)->where('task_id', $taskId)->where('status', '0');
        if (! $authUser->hasRole('admin')) {
            $timelogs->whereNot('user_id', $authUser->id);
        }
        $rejectedCount = $timelogs->count();
        $timelogs = $timelogs->get();
        $item = '';
        $data = [];
        foreach ($timelogs as $key => $timelog) {
            $totalDuration = 0;
            $startTime = Carbon::parse($timelog->start_time);
            $endTime = Carbon::parse($timelog->end_time);
            $totalDuration = $endTime->diff($startTime)->format('%H H %I').' M';
            $actionBy = $timelog->timelogActionRemarks ? '<br /><a href="javascript:void(0)" class="btn-icon text-info action-by" data-id="'.$timelog->id.'">All Actions<em class="icon ni ni-file-docs align-middle"></em></a>' : '';
            $item = '<tr class="nk-tb-item">
            <td class="nk-tb-col tb-col-md">'.++$key.'</td>
            <td class="nk-tb-col tb-col-md">'.$timelog->user->name.'</td>
            <td class="nk-tb-col tb-col-md">'.Carbon::parse($timelog->date)->format('d-m-Y').'</td>
            <td class="nk-tb-col tb-col-md">'.Carbon::parse($timelog->start_time)->format('H:i').'-'.Carbon::parse($timelog->end_time)->format('H:i').'</td>
            <td class="nk-tb-col">'.$totalDuration.'</td>
            <td class="nk-tb-col tb-col-md">'.$timelog->memo.'<br /><b>Task</b> : '.$timelog->task->name.'<br /><b>Remarks</b> : '.$timelog->remarks.$actionBy.'</td>
            <td class="nk-tb-col tb-col-md status"><span class="badge badge-danger">Rejected</span></span></td>
            <td class="nk-tb-col action">
                <ul class="nk-tb-actions p-0 actions">
                <li class="nk-tb-action"><a class="btn btn-trigger btn-icon text-success approve" data-placement="top" data-id="'.$timelog->id.'" title="Approve" id="approve"><em class="icon ni ni-check"></em></a></li>
                <li class="nk-tb-action"><a class="btn btn-trigger btn-icon text-dark resubmit" data-placement="top" title="Resubmit" data-id="'.$timelog->id.'" data-toggle="modal" data-target="#reasonForResubmissionModal"><em class="icon ni ni-undo"></em></a></li>
            </ul>
            </td>
        </tr>';
            $data[$key] = $item;
        }
        $array = [implode('', $data), $rejectedCount];

        return $array;
    }

    /**
     * Returns time logs marked for resubmission for the selected task and project.
     */
    public function resubmitTimelogs($taskId, $projectId)
    {
        $authUser = auth()->user();
        $timelogs = Timelog::where('project_id', $projectId)->where('task_id', $taskId)->where('status', '3');
        if (! $authUser->hasRole('admin')) {
            $timelogs->whereNot('user_id', $authUser->id);
        }
        $timelogs = $timelogs->get();
        $resubmitCount = $timelogs->count();
        $item = '';
        $data = [];
        foreach ($timelogs as $key => $timelog) {
            $totalDuration = 0;
            $startTime = Carbon::parse($timelog->start_time);
            $endTime = Carbon::parse($timelog->end_time);
            $totalDuration = $endTime->diff($startTime)->format('%H H %I').' M';
            $actionBy = $timelog->timelogActionRemarks ? '<br /><a href="javascript:void(0)" class="btn-icon text-info action-by" data-id="'.$timelog->id.'">All Actions<em class="icon ni ni-file-docs align-middle"></em></a>' : '';
            $item = '<tr class="nk-tb-item">
            <td class="nk-tb-col tb-col-md">'.++$key.'</td>
            <td class="nk-tb-col tb-col-md">'.$timelog->user->name.'</td>
            <td class="nk-tb-col tb-col-md">'.Carbon::parse($timelog->date)->format('d-m-Y').'</td>
            <td class="nk-tb-col tb-col-md">'.Carbon::parse($timelog->start_time)->format('H:i').'-'.Carbon::parse($timelog->end_time)->format('H:i').'</td>
            <td class="nk-tb-col">'.$totalDuration.'</td>
            <td class="nk-tb-col tb-col-md">'.$timelog->memo.'<br /><b>Task</b> : '.$timelog->task->name.'<br /><b>Remarks</b> : '.$timelog->remarks.$actionBy.'</td>
            <td class="nk-tb-col tb-col-md status"><span class="badge badge-dark">Reassigned</span></span></td>
            <td class="nk-tb-col action">
                <ul class="nk-tb-actions p-0 actions">
                <li class="nk-tb-action"><a class="btn btn-trigger btn-icon text-success approve" data-placement="top" data-id="'.$timelog->id.'" title="Approve" id="approve"><em class="icon ni ni-check"></em></a></li>
                <li class="nk-tb-action"><a class="btn btn-trigger btn-icon text-danger reject" data-placement="top" title="Reject" data-id="'.$timelog->id.'" data-toggle="modal" data-target="#reasonForRejectionModal"><em class="icon ni ni-cross"></em></a></li>
            </ul>
            </td>
        </tr>';
            $data[$key] = $item;
        }
        $array = [implode('', $data), $resubmitCount];

        return $array;
    }

    /**
     * Returns milestones for the requested project.
     */
    public function projectMilestones(Request $request)
    {
        if ($request->project_id) {
            $milestones = Milestone::where('project_id', $request->project_id)->get();

            return response()->json(['success' => $milestones], 200);
        } else {
            return response()->json(['error' => 'An error occurred. Please try again.'], 400);
        }
    }

    /**
     * Derives cost inputs from the active project's tasks and recorded work.
     */
    public function calculateProjectExpenses(Request $request)
    {
        $month = $request->month;
        $year = $request->year;
        $project = Project::where('id', $request->id)->where('status', '1')->where('is_completed', '0')->first();
        if ($project) {
            if ($project->mf_1 == null || $project->mf_1 == 0) {
                $mf1 = 1;
            } else {
                $mf1 = $project->mf_1;
            }
            $totalTasks = TaskEmployee::whereMonth('deadline', $month)->whereYear('deadline', $year)->get()->groupBy('user_id');
            $totalConsumedHours = $totalConsumedHoursInProject = [];
            foreach ($totalTasks as $key => $totalTask) {
                $difference = 0;
                $totalConsumedHours[$key] = 0;
                foreach ($totalTask as $item) {
                    $difference += $item->estimated_hours;
                }
                $totalConsumedHours[$key] = $difference;
            }
            $tasks = Task::where('project_id', $request->id)->get();
            $taskEmployees = [];
            foreach ($tasks as $key => $task) {
                $taskEmployees[$key] = TaskEmployee::where('task_id', $task->id)->whereMonth('deadline', $month)->whereYear('deadline', $year)->get()->groupBy('user_id');
            }
            foreach ($taskEmployees as $key => $taskEmployee) {
                $difference = 0;
                foreach ($taskEmployee as $key => $task) {
                    $totalConsumedHoursInProject[$key] = 0;
                    if ($task[0]) {
                        $difference += $task[0]->estimated_hours;
                    }
                }
                $totalConsumedHoursInProject[$key] = $difference;
            }
            foreach ($totalConsumedHours as $userId => $item) {
                $employee = Employee::where('user_id', $userId)->first();
                if ($employee) {
                    $salary = $employee->basic_salary / 12;
                    $consumedHours = $totalConsumedHoursInProject[$userId] ?? 0;
                    $totalExpense = ($consumedHours / $item * $salary + $consumedHours / $item * $salary / 100 * 10) * $mf1;
                    if ($totalExpense > 0) {
                        $oldExpense = Expense::whereMonth('date', $month)->whereYear('date', $year)->where('employee_user_id', $userId)->first();
                        if ($oldExpense) {
                            $oldExpense->amount = $totalExpense;
                            $oldExpense->total_amount = $totalExpense;
                            $oldExpense->description = 'Expense created for Project: '.$project->name.' <br/> For Employee: '.$employee->fullName.' ('.$employee->employee_id.') <br/> @Consumed '.$consumedHours.' hours';
                            $oldExpense->update();
                        } else {
                            $expense = new Expense;
                            $expense->employee_user_id = $userId;
                            $expense->date = Carbon::parse($month.'/01/'.$year)->endOfMonth();
                            $expense->amount = $totalExpense;
                            $expense->description = 'Expense created for Project: '.$project->name.' <br/> For Employee: '.$employee->fullName.' ('.$employee->employee_id.') <br/> @Consumed '.$consumedHours.' hours';
                            $expense->type_id = config('variable.project_expense_type_id');
                            $expense->tax_amount = 0;
                            $expense->total_amount = $totalExpense;
                            $expense->only_admin = 1;
                            $expense->project_id = $project->id;
                            $expense->save();
                        }
                    }
                }
            }

            return response()->json(['success' => 'Project expenses created successfully.'], 200);
        } else {
            return response()->json(['error' => 'An error occurred. Please try again.'], 404);
        }
    }

    /**
     * Records the calculated expense for an active, unfinished project.
     */
    public function storeExpense(Request $request)
    {
        $project = Project::where('id', $request->id)->where('status', '1')->where('is_completed', '0')->first();
        if ($project) {
            $expense = new Expense;
            $expense->employee_user_id = config('variable.accounts_user_id');
            $expense->date = $request->date;
            $expense->supplier_id = $request->supplier_id;
            $expense->amount = $request->amount;
            $expense->description = $request->description.' <br/> Expense created for Project: '.$project->name;
            $expense->type_id = $request->type_id;
            $expense->tax_percentage = $request->tax_percentage;
            $expense->tax_amount = $request->tax_amount;
            $expense->total_amount = $request->amount + $request->tax_amount;
            $expense->only_admin = 1;
            $expense->project_id = $request->id;
            if ($request->file('bill')) {
                $bill = $request->file('bill');
                $billFileName = time().'.'.$request->file('bill')->getClientOriginalExtension();
                $billFilePath = storage_path('app/private/expense/bills');
                $bill->move($billFilePath, $billFileName);
                $expense->bill = $billFileName;
            }
            if ($expense->save()) {
                return response()->json(['success' => 'Expense generated successfully'], 200);
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.'], 400);
            }
        } else {
            return response()->json(['error' => 'An error occurred. Please try again.'], 400);
        }
    }

    /**
     * Looks up employee leave entries in the requested date range.
     */
    public function fetchLeaves(Request $request)
    {
        $leaves = Leave::where('employee_id', $request->employee_id)->whereBetween('date', [$request->start_date, $request->end_date])->orderBy('date', 'asc')->get();
        if ($leaves) {
            $response = '';
        } else {
            $response = '<tr><td colspan="5" class="text-center">No Record Found</td></tr>';
        }
        foreach ($leaves as $key => $leave) {
            if ($leave->status == 0) {
                $status = '<span class="badge badge-dim badge-danger">Rejected</span>';
            } elseif ($leave->status == 1) {
                $status = '<span class="badge badge-dim badge-success">Approved</span>';
            } else {
                $status = '<span class="badge badge-dim badge-warning">Pending</span></span>';
            }
            $leaveType = ucwords($leave->leaveType->name);
            if ($leave->duration == 'half') {
                $leaveType .= ' - Half Day';
            }
            $memo = $leave->memo;
            if ($leave->attachment) {
                $memo = `<a href="asset('storage/files/leaves' . '/' . {$leave->attachment})" target="_blank">Attachment</a>`;
            }
            if ($leave->remarks != 'null') {
                $memo = 'Remarks :'.$leave->remarks;
            }
            $response .= '<tr class="nk-tb-item"><td class="nk-tb-col tb-col-md">'.++$key.'</td><td class="nk-tb-col tb-col-md">'.$leaveType.'</td><td class="nk-tb-col tb-col-md">'.Carbon::parse($leave->date)->format('d-m-Y').'</td><td class="nk-tb-col">'.$memo.'</td><td class="nk-tb-col tb-col-md status">'.$status.'</td></tr>';
        }

        return response()->json(['data' => $response], 200);
    }

    /**
     * Looks up an employee's task assignments by deadline.
     */
    public function fetchTasks(Request $request)
    {
        $tasks = TaskEmployee::where('user_id', $request->user_id)->whereBetween('deadline', [$request->start_date, $request->end_date])->orderBy('deadline', 'asc')->get();
        if ($tasks) {
            $response = '';
            foreach ($tasks as $key => $task) {
                if ($task->status == 1) {
                    $status = '<span class="badge">Completed</span>';
                } elseif ($task->status == 2) {
                    $status = '<span class="badge">In-Progress</span>';
                } else {
                    $status = '<span class="badge">Queued</span>';
                }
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
                $totalConsumedTime = $totalHourDuration.'H '.$totalMinuteDuration.'M';
                $response .= '<tr class="nk-tb-item"><td class="nk-tb-col">'.++$key.'</td><td class="nk-tb-col">'.Carbon::parse($task->deadline)->format('d F Y').'</td><td class="nk-tb-col">'.$task->details.'</td><td class="nk-tb-col">'.$task->estimated_hours.'H</td><td class="nk-tb-col">'.$totalConsumedTime.'</td><td class="nk-tb-col">'.$status.'</td></tr>';
            }
        } else {
            $response = '<tr><td colspan="5" class="text-center">No Record Found</td></tr>';
        }

        return response()->json(['data' => $response], 200);
    }

    /**
     * Returns the project with readable lists of employees, managers, and deputy managers.
     */
    public function view($id)
    {
        if (auth()->user()->hasPermissionTo('project_read')) {
            $project = Project::where('id', $id)->first();
            if ($project) {
                $projectEmployeeString = fetchProjectEmployeeString($id);
                $projectManagerString = fetchProjectManagerString($id);
                $projectSubManagerString = fetchProjectManagerString($id);
            }

            return compact('project', 'projectEmployeeString', 'projectManagerString', 'projectSubManagerString');
        }
    }
}
