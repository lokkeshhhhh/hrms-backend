<?php

namespace App\Services\Project;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskEmployee;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TaskService
{
    /**
     * Lists project tasks assigned to the signed-in employee.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('task_own_read')) {
            $employeeTasks = TaskEmployee::where('user_id', auth()->user()->id)->where('status', '!=', 1)->with('PoaItem:id,sub_task_id,allocated_hours,complete_today,remarks')->withCount('PoaItem as poa_item_count');
            $employeeTasks = $employeeTasks->orderBy('poa_item_count', 'desc')->orderBy('deadline')->get();

            return compact('employeeTasks');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads the task assignment and related project information for the employee.
     */
    public function view(Request $request)
    {
        if (auth()->user()->hasPermissionTo('task_own_read')) {
            $role = '';
            $employeeTask = TaskEmployee::where('id', $request->id)->first();
            if ($employeeTask) {
                $task = Task::where('id', $employeeTask->task_id)->first();
                if ($task) {
                    $project = Project::where('id', $task->project_id)->first();
                    $priority = ucfirst($task->Priority->value);

                    return response()->json(['task' => $task, 'task_employee' => $employeeTask, 'project' => $project, 'priority' => $priority]);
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
     * Marks the selected employee task assignment as complete.
     */
    public function employeeMarkComplete(Request $request)
    {
        if (auth()->user()->hasPermissionTo('task_own_read')) {
            $onTime = null;
            $employeeTask = TaskEmployee::where('id', $request->id)->first();
            if ($employeeTask) {
                $employeeTask->status = 1;
                $employeeTask->task_completion_date = Carbon::now();
                if ($employeeTask->update()) {
                    // Checking current date with deadline
                    if ($employeeTask->deadline >= Carbon::now()->toDateString()) {
                        $onTime = 1;
                    } else {
                        $onTime = 0;
                    }

                    return response()->json(['success' => 'Task Marked as Completed Successfully', 'onTime' => $onTime]);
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
     * Starts an employee task assignment and moves the parent task into progress when applicable.
     */
    public function employeeMarkInProgress(Request $request)
    {
        if (auth()->user()->hasPermissionTo('task_own_read')) {
            $employeeTask = TaskEmployee::where('id', $request->id)->first();
            if ($employeeTask) {
                $employeeTask->status = 2;
                $employeeTask->start_time = Carbon::now();
                if ($employeeTask->update()) {
                    if ($employeeTask->task_id) {
                        $task = Task::where('id', $employeeTask->task_id)->first();
                        updateTaskStatus($task->id);
                        if ($employeeTask->task->milestone) {
                            updateMilestoneStatus($employeeTask->task->milestone->id);
                        }
                    }

                    return response()->json(['success' => 'Task Marked In Progress Completed Successfully']);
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
}
