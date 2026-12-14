<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Api\ApiController;
use App\Services\Project\POAService;
use Illuminate\Http\Request;

final class POAController extends ApiController
{
    public function __construct(private readonly POAService $service) {}

    /**
     * Lists plans of action available to the current user.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads projects available to the caller for a new plan-of-action report.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a plan-of-action report and its items.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the selected plan of action and its agenda items.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Saves changes to the plan-of-action report and its items.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Returns details for the selected plan-of-action report.
     */
    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    /**
     * Removes a plan of action and its associated items.
     */
    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    /**
     * Lists weekly plans of action available to the signed-in user.
     */
    public function weeklyIndex()
    {
        return $this->respond($this->service->weeklyIndex());
    }

    /**
     * Returns eligible week ranges for a new weekly plan of action.
     */
    public function weeklyCreate()
    {
        return $this->respond($this->service->weeklyCreate());
    }

    /**
     * Saves a new weekly plan of action.
     */
    public function weeklyStore(Request $request)
    {
        return $this->respond($this->service->weeklyStore($request));
    }

    /**
     * Loads a weekly plan of action and the available week ranges for editing.
     */
    public function weeklyEdit($id)
    {
        return $this->respond($this->service->weeklyEdit($id));
    }

    /**
     * Saves changes to the selected weekly plan of action.
     */
    public function weeklyUpdate(Request $request, $id)
    {
        return $this->respond($this->service->weeklyUpdate($request, $id));
    }

    /**
     * Returns the report date and content for the selected weekly plan of action.
     */
    public function weeklyView($id)
    {
        return $this->respond($this->service->weeklyView($id));
    }

    /**
     * Deletes the selected weekly plan of action when the caller has access.
     */
    public function weeklyDestroy($id)
    {
        return $this->respond($this->service->weeklyDestroy($id));
    }

    /**
     * Lists employees assigned to the selected project.
     */
    public function fetchMembers(Request $request)
    {
        return $this->respond($this->service->fetchMembers($request));
    }

    /**
     * Queues delivery of the selected plan-of-action report.
     */
    public function mailReport(Request $request)
    {
        return $this->respond($this->service->mailReport($request));
    }

    /**
     * Adds an agenda item to the signed-in user's plan of action for the project and date.
     */
    public function addToAgenda(Request $request)
    {
        return $this->respond($this->service->addToAgenda($request));
    }
}
