<?php

namespace App\Services\Project;

use App\Models\Expense;
use App\Models\ExpenseType;
use App\Models\Project;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ProjectExpenseService
{
    /**
     * Lists project expenses with project and date-range filters.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('project_expense_read')) {
            $start = Carbon::now()->startOfMonth()->format('Y-m-d');
            $end = Carbon::now()->format('Y-m-d');
            $projects = Project::where('status', '1')->orderBy('name', 'asc')->get();
            $projectExpenses = Expense::whereBetween('date', [$start, $end])->where('project_id', '!=', null)->orderBy('date', 'desc')->get();

            return compact('projectExpenses', 'start', 'end', 'projects');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Filters project expenses by date and project criteria.
     */
    public function filterProjectExpenses(Request $request)
    {
        $projectId = null;
        if ($request->project_id) {
            $projectId = $request->project_id;
        }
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
        if ($projectId != null && $start != null && $end != null) {
            $projectExpenses = Expense::where('project_id', $projectId)->whereBetween('date', [$start, $end])->orderBy('date', 'desc')->get();
        } elseif ($projectId != null) {
            $projectExpenses = Expense::where('project_id', $projectId)->orderBy('date', 'desc')->get();
        } elseif ($start != null && $end != null) {
            $projectExpenses = Expense::where('project_id', '!=', null)->whereBetween('date', [$start, $end])->orderBy('date', 'desc')->get();
        } else {
            $start = Carbon::now()->subMonths(1);
            $end = Carbon::now();
            $projectExpenses = Expense::where('project_id', '!=', null)->whereBetween('date', [$start, $end])->orderBy('date', 'desc')->get();
        }
        if ($start) {
            $start = Carbon::parse($start)->toDateString();
            $end = Carbon::parse($end)->toDateString();
        }
        $projects = Project::where('status', 1)->orderBy('name', 'asc')->get();

        return compact('projectExpenses', 'projects', 'projectId', 'start', 'end');
    }

    /**
     * Lists expenses recorded against one project and returns project choices for filtering.
     */
    public function projectExpense($id)
    {
        $projects = Project::where('status', '1')->orderBy('name', 'asc')->get();
        $projectId = $id;
        $projectExpenses = Expense::where('project_id', $id)->orderBy('date', 'desc')->get();

        return compact('projectExpenses', 'projects', 'projectId');
    }

    /**
     * Updates the review status of the selected expense.
     */
    public function changeStatus(Request $request)
    {
        $expense = Expense::where('id', $request->id)->first();
        $expense->status = $request->status;
        if ($expense->update()) {
            return response()->json(['success' => 'Status Changed Successfully.']);
        } else {
            return response()->json(['error' => 'An error occurred.']);
        }
    }

    /**
     * Returns active projects and expense types for the new expense form.
     */
    public function create()
    {
        return [
            'projects' => Project::where('status', 1)->orderBy('name')->get(),
            'types' => ExpenseType::orderBy('name')->get(),
        ];
    }

    /**
     * Loads a project expense with the selectable projects and expense types.
     */
    public function edit(int $id)
    {
        return ['expense' => Expense::whereNotNull('project_id')->findOrFail($id), ...$this->create()];
    }

    /**
     * Validates the submitted amount, date, project, and expense type before saving the expense.
     */
    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'type_id' => ['required', 'exists:expense_types,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'date' => ['required', 'date'],
            'description' => ['nullable', 'string'],
        ]);
        $expense = Expense::whereNotNull('project_id')->findOrFail($id);
        $expense->update($data);

        return ['expense' => $expense];
    }

    /**
     * Removes the selected project expense.
     */
    public function delete(int $id)
    {
        Expense::whereNotNull('project_id')->findOrFail($id)->delete();

        return response()->noContent();
    }
}
