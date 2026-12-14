<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Api\ApiController;
use App\Services\Project\ProjectExpenseService;
use Illuminate\Http\Request;

final class ProjectExpenseController extends ApiController
{
    public function __construct(private readonly ProjectExpenseService $service) {}

    /**
     * Lists project expenses with project and date-range filters.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Filters project expenses by date and project criteria.
     */
    public function filterProjectExpenses(Request $request)
    {
        return $this->respond($this->service->filterProjectExpenses($request));
    }

    /**
     * Lists expenses recorded against one project and returns project choices for filtering.
     */
    public function projectExpense($id)
    {
        return $this->respond($this->service->projectExpense($id));
    }

    /**
     * Updates the review status of the selected expense.
     */
    public function changeStatus(Request $request)
    {
        return $this->respond($this->service->changeStatus($request));
    }

    /**
     * Returns active projects and expense types for the new expense form.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Loads a project expense with the selectable projects and expense types.
     */
    public function edit(int $id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Validates the submitted amount, date, project, and expense type before saving the expense.
     */
    public function update(Request $request, int $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the selected project expense.
     */
    public function delete(int $id)
    {
        return $this->respond($this->service->delete($id));
    }
}
