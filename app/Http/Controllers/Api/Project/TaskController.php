<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Api\ApiController;
use App\Services\Project\TaskService;
use Illuminate\Http\Request;

final class TaskController extends ApiController
{
    public function __construct(private readonly TaskService $service) {}

    /**
     * Lists project tasks assigned to the signed-in employee.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads the task assignment and related project information for the employee.
     */
    public function view(Request $request)
    {
        return $this->respond($this->service->view($request));
    }

    /**
     * Marks the selected employee task assignment as complete.
     */
    public function employeeMarkComplete(Request $request)
    {
        return $this->respond($this->service->employeeMarkComplete($request));
    }

    /**
     * Starts an employee task assignment and moves the parent task into progress when applicable.
     */
    public function employeeMarkInProgress(Request $request)
    {
        return $this->respond($this->service->employeeMarkInProgress($request));
    }
}
