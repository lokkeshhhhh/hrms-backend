<?php

namespace App\Services\Salaries;

use App\Enums\Employee\EmployeeStatus;
use App\Models\Employee;
use App\Models\SalaryBifurcation;
use App\Models\SalaryBifurcationMaster;
use App\Services\SalaryCalculationService;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SalaryBifurcationService
{
    /**
     * Lists employee salary breakdowns and provides the employee and employment filters.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('salary_bifurcation_read')) {
            $mode = request()->routeIs('salaryBifurcation.archived') ? 'archived' : (request()->routeIs('salaryBifurcation.archivedEmployees') ? 'archived_employees' : 'active');
            $bifurcations = SalaryBifurcation::with(['employee', 'master'])->whereHas('employee', function ($query) use ($mode) {
                $this->scopeEmployeeStatus($query, $mode === 'archived_employees');
            })->when($mode === 'archived', function ($query) {
                $query->whereNotNull('valid_to');
            })->when($mode === 'active', function ($query) {
                $query->whereNull('valid_to');
            })->get();
            $employees = $this->scopeEmployeeStatus(Employee::query(), $mode === 'archived_employees')->orderBy('fname', 'asc')->get();

            return compact('bifurcations', 'employees', 'mode');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Applies the employee visibility and employment filters used in salary breakdowns.
     */
    private function scopeEmployeeStatus($query, $archived)
    {
        if ($archived) {
            $query->where(function ($q) {
                $q->whereIn('status', EmployeeStatus::archived());
            });
        } else {
            $query->whereIn('status', [...EmployeeStatus::working(), EmployeeStatus::Onboarding]);
        }

        return $query;
    }

    /**
     * Loads salary component templates and employee options for configuring a salary breakdown.
     */
    public function create()
    {
        return $this->createView();
    }

    /**
     * Loads the salary breakdown form with the employee, role, and cost to company preselected.
     */
    public function createForEmployee(Request $request)
    {
        return $this->createView($request->id, $request->selected_role_id, $request->ctc);
    }

    /**
     * Loads eligible employees and salary component templates for a new salary breakdown.
     */
    private function createView($selectedEmployeeId = null, $selectedRoleId = null, $ctc = null)
    {
        if (auth()->user()->hasPermissionTo('salary_bifurcation_create')) {
            $employees = Employee::query();
            if ($selectedEmployeeId) {
                $employees = $employees->where('id', $selectedEmployeeId);
            } else {
                $employees = $employees->working()->oldest('fname');
            }
            $employees = $employees->get();
            $masters = SalaryBifurcationMaster::all();

            return compact('employees', 'selectedEmployeeId', 'selectedRoleId', 'ctc', 'masters');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Stores the employee's salary components.
     */
    public function store(Request $request)
    {
        // TODO Saurabh - No dates can overlap in salary bifurcation for same employee
        if (auth()->user()->hasPermissionTo('salary_bifurcation_create')) {
            $oldSalaryBifurcation = SalaryBifurcation::where('employee_id', $request->employee_id)->where('valid_to', null)->latest()->first();
            if ($oldSalaryBifurcation) {
                $oldSalaryBifurcation->valid_to = Carbon::parse($request->valid_from)->subDay();
                $oldSalaryBifurcation->update();
            }
            $calculationService = new SalaryCalculationService;
            $calculated = $calculationService->calculateAttributes($request->ctc, $request->salary_bifurcation_master_id);
            $bifurcation = new SalaryBifurcation;
            $bifurcation->employee_id = $request->employee_id;
            $bifurcation->salary_bifurcation_master_id = $request->salary_bifurcation_master_id;
            $bifurcation->ctc = $request->ctc;
            // TODO: Confirm impact on employee's CTC.
            $bifurcation->fixed_salary = $calculated['fixed_salary'] ?? $request->ctc / 12;
            $bifurcation->gross_salary = $calculated['gross_salary'];
            $bifurcation->tds_percentage = $request->tds_percentage;
            $bifurcation->basic_salary = $calculated['basic_salary'] ?? 0;
            $bifurcation->pf_one_percentage = $calculated['pf_one_percentage'] ?? null;
            $bifurcation->pf_two_percentage = $calculated['pf_two_percentage'] ?? null;
            $bifurcation->pf_one = $calculated['pf_one'] ?? 0;
            $bifurcation->pf_two = $calculated['pf_two'] ?? 0;
            $bifurcation->statutory_fees = $calculated['statutory_fees'] ?? 0;
            $bifurcation->cnps = $calculated['cnps'] ?? 0;
            $bifurcation->hra = $calculated['hra'] ?? 0;
            $bifurcation->special_allowance = $calculated['special_allowance'] ?? 0;
            $bifurcation->cc_allowance = $calculated['cc_allowance'] ?? 0;
            $bifurcation->esi_employee = $calculated['esi_employee'] ?? 0;
            $bifurcation->esi_employer = $calculated['esi_employer'] ?? 0;
            $bifurcation->bonus = $calculated['bonus'] ?? 0;
            $bifurcation->gratuity = $calculated['gratuity'] ?? 0;
            $bifurcation->valid_from = $request->valid_from;
            $bifurcation->valid_to = $request->valid_to;
            if ($bifurcation->save()) {
                return ApiPayload::result('message', 'Bifurcation added successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads the employee's salary breakdown and the component templates available for changes.
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('salary_bifurcation_update')) {
            $bifurcation = SalaryBifurcation::where('id', $id)->first();
            if (is_null($bifurcation)) {
                return ApiPayload::result('error', 'Bifurcation does not exist, please check.');
            }
            $employees = Employee::working()->orderBy('fname', 'asc')->get();
            $masters = SalaryBifurcationMaster::all();

            return compact('bifurcation', 'employees', 'masters');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Saves changes to the selected employee salary breakdown.
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('salary_bifurcation_update')) {
            $bifurcation = SalaryBifurcation::where('id', $id)->first();
            if ($bifurcation) {
                $calculationService = new SalaryCalculationService;
                $calculated = $calculationService->calculateAttributes($request->ctc, $request->salary_bifurcation_master_id);
                $bifurcation->employee_id = $request->employee_id;
                $bifurcation->salary_bifurcation_master_id = $request->salary_bifurcation_master_id;
                $bifurcation->ctc = $request->ctc;
                // TODO: Confirm impact on employee's CTC.
                $bifurcation->fixed_salary = $calculated['fixed_salary'] ?? $request->ctc / 12;
                $bifurcation->gross_salary = $calculated['gross_salary'];
                $bifurcation->tds_percentage = $request->tds_percentage;
                $bifurcation->basic_salary = $calculated['basic_salary'] ?? 0;
                $bifurcation->pf_one_percentage = $calculated['pf_one_percentage'] ?? null;
                $bifurcation->pf_two_percentage = $calculated['pf_two_percentage'] ?? null;
                $bifurcation->pf_one = $calculated['pf_one'] ?? 0;
                $bifurcation->pf_two = $calculated['pf_two'] ?? 0;
                $bifurcation->statutory_fees = $calculated['statutory_fees'] ?? 0;
                $bifurcation->cnps = $calculated['cnps'] ?? 0;
                $bifurcation->hra = $calculated['hra'] ?? 0;
                $bifurcation->special_allowance = $calculated['special_allowance'] ?? 0;
                $bifurcation->cc_allowance = $calculated['cc_allowance'] ?? 0;
                $bifurcation->esi_employee = $calculated['esi_employee'] ?? 0;
                $bifurcation->esi_employer = $calculated['esi_employer'] ?? 0;
                $bifurcation->bonus = $calculated['bonus'] ?? 0;
                $bifurcation->gratuity = $calculated['gratuity'] ?? 0;
                $bifurcation->valid_from = $request->valid_from;
                $bifurcation->valid_to = $request->valid_to;
                if ($bifurcation->update()) {
                    return ApiPayload::result('message', 'Bifurcation updated successfully');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns the selected employee's existing salary breakdown for payroll setup.
     */
    public function fetchSalary(Request $request)
    {
        $employee = Employee::where('id', $request->id)->visible()->selectEmployeeFields(['id', 'is_hidden', 'ctc', 'employment_type'])->firstOrFail();

        return response()->json(['ctc' => $employee->ctc, 'employment_type' => $employee->employment_type]);
    }

    /**
     * Removes the selected employee salary breakdown.
     */
    public function destroy($id)
    {
        if (auth()->user()->hasPermissionTo('salary_bifurcation.delete')) {
            SalaryBifurcation::where('id', $id)->delete();

            return ApiPayload::result('message', 'Bifurcation deleted successfully');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Filters employee salary breakdowns by employment visibility and the requested criteria.
     */
    public function filter(Request $request)
    {
        $mode = $request->mode === 'archived' || $request->mode === 'archived_employees' ? $request->mode : 'active';
        $employeeId = (int) $request->employee;
        $effectiveDate = $request->effective_date;
        $bifurcations = SalaryBifurcation::with(['employee', 'master'])->whereHas('employee', function ($query) use ($mode) {
            $this->scopeEmployeeStatus($query, $mode === 'archived_employees');
        })->when($mode === 'archived', function ($query) {
            $query->whereNotNull('valid_to');
        })->when($mode === 'active', function ($query) {
            $query->whereNull('valid_to');
        })->when($employeeId, function ($query) use ($employeeId) {
            $query->whereRelation('employee', 'user_id', $employeeId);
        })->when($effectiveDate, function ($query) use ($effectiveDate) {
            $query->where('valid_from', '>=', $effectiveDate);
        })->get();
        $employees = $this->scopeEmployeeStatus(Employee::query(), $mode === 'archived_employees')->orderBy('fname', 'asc')->get();

        return compact('bifurcations', 'employees', 'employeeId', 'effectiveDate', 'mode');
    }
}
