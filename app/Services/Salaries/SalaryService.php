<?php

namespace App\Services\Salaries;

use App\Enums\Leaves\PolicyLeaveType;
use App\Events\ActivityLog;
use App\Exports\BankSheetExport;
use App\Exports\SalaryExport;
use App\Http\Requests\SalaryRequest;
use App\Models\AttendanceLog;
use App\Models\Dropdown;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\FraudActivity;
use App\Models\Leave;
use App\Models\Salary;
use App\Models\SalaryBifurcation;
use App\Models\SalaryPayment;
use App\Models\Timelog;
use App\Services\SalaryCalculationService;
use App\Support\ApiPayload;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class SalaryService
{
    private $salaryStartDate;

    private $salaryEndDate;

    private $salaryPeriod;

    /**
     * Lists salary records with payroll period, employee, payment status, and bank filters.
     *
     * @return Response
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('salary_read')) {
            $monthNames = [];
            $years = [];
            $selectedEmployee = [];
            $status = 4;
            for ($m = 1; $m <= 12; $m++) {
                $monthNames[] = date('F', mktime(0, 0, 0, $m, 1, date('Y')));
            }
            for ($i = 0; $i < 5; $i++) {
                $years[] = Carbon::now()->subYear($i)->format('Y');
            }
            // $month = Carbon::now()->subMonth()->format('m');
            [$dataStartDate, $dataEndDate] = $this->getSalaryIndexDates();
            $salaries = Salary::whereBetween('salary_date', [$dataStartDate, $dataEndDate])->withSum('SalaryPayments as total_paid_amount', 'paid_amount')->get();
            $selectedYear = $dataEndDate->year;
            $month = $dataEndDate->month;
            $employees = Employee::visible()->orderBy('fname', 'asc')->get();
            $bankSources = Dropdown::where('key', 'bank')->get();

            return compact('salaries', 'monthNames', 'years', 'month', 'selectedYear', 'status', 'employees', 'selectedEmployee', 'bankSources');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Loads employees, payroll month, working days, and paid holidays for a new salary record.
     *
     * @return Response
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('salary_create')) {
            // $date = Carbon::now()->subMonth();
            [$month, $year] = $this->getSalaryDates();
            $salaryCycleStart = $this->salaryStartDate;
            $salaryCycleEnd = $this->salaryEndDate;
            $old = 0;
            $employees = Employee::working()->orderBy('fname', 'asc')->get();
            $monthNames = [];
            $years = [];
            $status = 4;
            for ($m = 1; $m <= 12; $m++) {
                $monthNames[] = date('F', mktime(0, 0, 0, $m, 1, date('Y')));
            }
            for ($i = 0; $i < 5; $i++) {
                $years[] = Carbon::now()->subYear($i)->format('Y');
            }
            $totalWorkingDays = getTotalWorkingDaysOfMonth($month, $year, $salaryCycleStart, $salaryCycleEnd);
            $paidHolidays = getPaidHolidaysOfMonth($month, $year, $salaryCycleStart, $salaryCycleEnd);
            $salaryCycleStart = $salaryCycleStart->format('jS M');
            $salaryCycleEnd = $salaryCycleEnd->format('jS M');

            return compact('employees', 'monthNames', 'years', 'month', 'year', 'old', 'salaryCycleStart', 'salaryCycleEnd', 'totalWorkingDays', 'paidHolidays');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Loads an employee's payroll inputs for the selected cycle.
     */
    public function fetchRecords(Request $request)
    {
        [$month, $year] = $this->getSalaryDates($request);
        $totalWorkingDays = getTotalWorkingDaysOfMonth($month, $year, $this->salaryStartDate, $this->salaryEndDate);
        $paidHolidays = getPaidHolidaysOfMonth($month, $year, $this->salaryStartDate, $this->salaryEndDate);
        $salaryPeriodDays = $this->salaryPeriod->count();
        /** @var Employee|null */
        $employee = Employee::where('id', $request->id)->visible()->selectEmployeeFields(['id', 'user_id', 'is_hidden', 'fname', 'mname', 'lname', 'basic_salary', 'employee_id', 'joining_date', 'resignation_acceptance_date', 'last_working_date', 'appointment_date'])->with(['SalaryBifurcations' => function (Builder $query) {
            $query->with('master:id,pf_type,pf_percentage,employment_type')->where(function (Builder $query) {
                $query->where('valid_to', '>=', $this->salaryEndDate->format('Y-m-d'))->orWhereNull('valid_to');
            })->where('valid_from', '<=', $this->salaryEndDate->format('Y-m-d'))->latest('id');
        }, 'AttendanceLogs' => function (Builder $query) {
            $query->whereBetween('date', [$this->salaryStartDate, $this->salaryEndDate])->select(['id', 'user_id', 'date', 'is_half', 'is_late']);
        }])->withCount(['Leaves as total_pending_leaves' => function (Builder $query) {
            $query->whereBetween('date', [$this->salaryStartDate, $this->salaryEndDate])->where('status', 2);
        }, 'Leaves as total_approved_paid_leaves' => function (Builder $query) {
            $query->whereBetween('date', [$this->salaryStartDate, $this->salaryEndDate])->where('leave_type_id', PolicyLeaveType::Paid->id())->where('status', '1');
        }, 'Leaves as total_approved_discretionary_leaves' => function (Builder $query) {
            $query->whereBetween('date', [$this->salaryStartDate, $this->salaryEndDate])->where('leave_type_id', PolicyLeaveType::DiscretionaryHoliday->id())->where('status', '1');
        }, 'Leaves as pending_ewds' => function (Builder $query) {
            $query->whereBetween('date', [$this->salaryStartDate, $this->salaryEndDate])->ofType(PolicyLeaveType::ExtraWorkingDay->id())->where('status', 2);
        }, 'Leaves as approved_ewds' => function (Builder $query) {
            $query->whereBetween('date', [$this->salaryStartDate, $this->salaryEndDate])->ofType(PolicyLeaveType::ExtraWorkingDay->id())->approved();
        }, 'Leaves as pending_wfhs' => function (Builder $query) {
            $query->whereBetween('date', [$this->salaryStartDate, $this->salaryEndDate])->ofType(PolicyLeaveType::WorkFromHome->id())->pending();
        }, 'Leaves as approved_wfhs' => function (Builder $query) {
            $query->whereBetween('date', [$this->salaryStartDate, $this->salaryEndDate])->ofType(PolicyLeaveType::WorkFromHome->id())->approved();
        }, 'Tickets as total_pending_tickets' => function (Builder $query) {
            $query->whereBetween('created_at', [$this->salaryStartDate, $this->salaryEndDate])->whereIn('status', ['0', '1']);
        }, 'Expenses as total_pending_expenses' => function (Builder $query) {
            $query->where('date', '<=', $this->salaryEndDate)->where('status', '0');
        }, 'Expenses as total_approved_expenses' => function (Builder $query) {
            $query->where('date', '<=', $this->salaryEndDate)->where('status', '1');
        }, 'Timelogs as total_pending_timelogs' => function (Builder $query) {
            $query->whereBetween('date', [$this->salaryStartDate, $this->salaryEndDate])->whereIn('status', ['2', '3']);
        }])->withSum(['Salaries as total_retention' => function (Builder $query) {
            $query->where('status', '!=', '0')->where('monthly_deduction', '!=', '0');
        }], 'monthly_deduction')->first();
        if (is_null($employee)) {
            return response()->json(['success' => false]);
        }
        $totalAttendanceLogCount = 0;
        $cwtCount = 0;
        $fdCount = 0;
        $hdCount = 0;
        $totalLateAttendances = 0;
        foreach ($employee->AttendanceLogs as $key => $attendanceLog) {
            $totalAttendanceLogCount += 1;
            $attendanceLogDate = date('Y-m-d', strtotime($attendanceLog->date));
            $timelogs = Timelog::where('user_id', $attendanceLog->user_id)->where('date', $attendanceLogDate)->get();
            if (count($timelogs) < 1 && $attendanceLog->is_half != '0') {
                // * Clockin but no timelogs.
                $cwtCount += 1;
            } else {
                // Using 'total_duration' accessor from Timelog model.
                /** @var float */
                $totalTlDuration = $timelogs->sum->total_duration;
                if ($totalTlDuration < 21600 && $attendanceLog->is_half == '2') {
                    // * Full day, timelog duration below 6 hours.
                    $fdCount += 1;
                } elseif ($totalTlDuration < 10800 && $attendanceLog->is_half == '1') {
                    // * Half day, timelog duration below 3 hours.
                    $hdCount += 1;
                }
            }
            if ($attendanceLog->is_late == '1') {
                $totalLateAttendances += 1;
            }
        }
        $employee->all_attendance_logs = $totalAttendanceLogCount;
        $employee->cwt_flag_logs = $cwtCount;
        $employee->fd_flag_logs = $fdCount;
        $employee->hd_flag_logs = $hdCount;
        $existingSalaryBifurcation = $employee->SalaryBifurcations->first();
        $employee->pending_retention_amount = $existingSalaryBifurcation ? $existingSalaryBifurcation->basic_salary * 2.5 - $employee->total_retention : null;
        $paidLeaves = (float) Leave::of($employee->id)->ofType(PolicyLeaveType::Paid->id())->approved()
            ->whereBetween('date', [$this->salaryStartDate, $this->salaryEndDate])->sum('quantity');
        $discretionaryLeaves = (float) Leave::of($employee->id)->ofType(PolicyLeaveType::DiscretionaryHoliday->id())->approved()
            ->whereBetween('date', [$this->salaryStartDate, $this->salaryEndDate])->sum('quantity');
        $unsanctionedLeaves = Leave::where('employee_id', $employee->id)->whereBetween('date', [$this->salaryStartDate, $this->salaryEndDate])->where('leave_type_id', PolicyLeaveType::Unsanctioned->id())->where('status', '1')->get()->each(function (Leave $unsanctionedLeave) use ($employee) {
            $unsanctionedLeave->user_id = $employee->user_id;
            [$isFraudActivity, $attendanceLog] = $this->checkForAttendanceFraud($unsanctionedLeave);
            if ($isFraudActivity) {
                $this->createFraudActivity($attendanceLog);
            }
        });
        // All approved expenses
        $monthlyTotalExpense = $this->getEmployeeApprovedMonthlyExpense($employee->user_id, $month, $year);
        $totalPresents = $this->getEmployeePresents($employee->user_id, $month, $year);
        $totalLateCounts = $this->getEmployeeLates($employee->user_id, $month, $year);
        // * Deprecated on 2024-09-30 after discussion with Abhijeet sir.
        // TODO: To be removed later on.
        // if ($employee->is_probation == 1) {
        //     $paidHolidays['working'] = 0;
        // }
        $casualLeaves = $totalWorkingDays - ($paidHolidays['working'] + $totalPresents + $paidLeaves + $discretionaryLeaves);
        // Retention Amount Calculation
        $retentionTillDate = $this->getRetentionTillDate($employee->id);
        $isPromoted = $this->getPromotionStatus($employee->id);
        $monthlyDeduction = $existingSalaryBifurcation ? $existingSalaryBifurcation->basic_salary * 2.5 * 0.1 : 0;
        // $monthlyDeduction = getMonthlyRetentionAmount($employee->basic_salary, $retentionTillDate, $isPromoted);
        $extraWorkingRequests = getExtraWorkingDay($employee, $month, $year, $this->salaryStartDate, $this->salaryEndDate);
        $salaryCycleEnd = $this->salaryEndDate->format('Y-m-d');
        $salaryCycleStart = $this->salaryStartDate->format('Y-m-d');

        return response()->json(['employee' => $employee, 'success' => true, 'salary_cycle_start' => $salaryCycleStart, 'salary_cycle_end' => $salaryCycleEnd, 'total_amount' => $monthlyTotalExpense, 'paid_leave_count' => $paidLeaves, 'discretionary_leaves' => $discretionaryLeaves, 'working_days' => $totalPresents, 'total_working_days' => $totalWorkingDays, 'total_paid_holidays' => $paidHolidays['all'], 'paid_holidays' => $paidHolidays['working'], 'late_count' => $totalLateCounts, 'unsanctioned_leaves' => count($unsanctionedLeaves), 'casual_leave' => $casualLeaves, 'monthly_deduction' => $monthlyDeduction, 'extra_working_requests' => $extraWorkingRequests, 'salary_period_days' => $salaryPeriodDays, 'total_late_attendances' => $totalLateAttendances]);
    }

    /**
     * Creates salary records for the selected payroll cycle.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(SalaryRequest $request)
    {
        // TODO Saurabh - Request Verification
        if (auth()->user()->hasPermissionTo('salary_create')) {
            [$month, $year] = $this->getSalaryDates($request);
            $totalWorkingDays = getTotalWorkingDaysOfMonth($month, $year, $this->salaryStartDate, $this->salaryEndDate);
            $paidHolidaysCount = getPaidHolidaysOfMonth($month, $year, $this->salaryStartDate, $this->salaryEndDate)['working'];
            $actualWorkingDays = $totalWorkingDays - $paidHolidaysCount;
            // TWD = WD + PL + CL
            // Employee PH Count <= Allowed PH in month
            if ($request->working_days + $request->paid_leaves + $request->casual_leave == $actualWorkingDays && $request->paid_holidays <= $paidHolidaysCount) {
                // Fetching salary bifurcation
                $employeeId = $request->employee_id;
                $salaryBifurcation = $this->fetchSalaryBifurcation($employeeId, $this->salaryEndDate);
                if ($salaryBifurcation == null) {
                    return ApiPayload::result('error', 'Please create salary bifurcation for the employee before creating the salary.');
                }
                // Total salary calculation
                $calculationResult = $this->calculateSalary($salaryBifurcation, $request, $totalWorkingDays);
                $salary = new Salary;
                $salary->employee_id = $employeeId;
                $salary->monthly_deduction = $request->monthly_deduction;
                $salary->paid_leaves = $request->paid_leaves;
                $salary->working_days = $request->working_days;
                $salary->other_amount = $request->other_amount;
                $salary->remarks = $request->remarks;
                $salary->unsanction_leave = $request->unsanctioned_leaves;
                $salary->casual_leave = $request->casual_leave;
                $salary->paid_holidays = $request->paid_holidays;
                $salary->salary_date = $this->salaryEndDate;
                $salary->late_count = $request->late_count;
                $salary->incentives = $request->incentives ?? '0';
                $salary->total_days = $totalWorkingDays;
                $salary->expense_amount = $request->expense_amount;
                $salary->leave_deduction = $calculationResult['deductedLeaveAmount'];
                $salary->total_salary = round($calculationResult['totalSalary'], 2);
                $salary->fixed_salary = $salaryBifurcation->fixed_salary;
                $salary->tds = $request->tds;
                $salary->basic_salary = $salaryBifurcation->basic_salary;
                $salary->pf_one = $calculationResult['pf_one'];
                $salary->pf_two = $calculationResult['pf_two'];
                $salary->statutory_fees = $calculationResult['statutory_fees'];
                $salary->cnps = $request->cnps;
                $salary->hra = $salaryBifurcation->hra;
                $salary->cc_allowance = $salaryBifurcation->cc_allowance;
                $salary->special_allowance = $salaryBifurcation->special_allowance;
                $salary->esi_employee = $salaryBifurcation->esi_employee;
                $salary->esi_employer = $salaryBifurcation->esi_employer;
                $salary->bonus = $salaryBifurcation->bonus;
                $salary->gratuity = $salaryBifurcation->gratuity;
                if ($salary->save()) {
                    return ApiPayload::result('message', 'Salary Created Successfully');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            } else {
                return ApiPayload::result('error', "TWD: {$actualWorkingDays} should be equal to the sum of WD: {$request->working_days}, PL: {$request->paid_leaves} and LWP: {$request->casual_leave}");
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    // ! NOT IN USE
    /**
     * Saves the calculated salaries for the selected payroll month and employees.
     */
    public function storeMonthlysalary(Request $request)
    {
        if (auth()->user()->hasPermissionTo('salary_create')) {
            [$month, $year] = $this->getSalaryDates();
            $totalWorkingDays = getTotalWorkingDaysOfMonth($month, $year, $this->salaryStartDate, $this->salaryEndDate);
            $paidHolidaysCount = count(getPaidHolidaysOfMonth($month, $year, $this->salaryStartDate, $this->salaryEndDate));
            $salaryNotCreated = [];
            if ($request->employee) {
                $employeeIds = $request->employee['id'];
                $employees = Employee::whereIn('id', $employeeIds)->select('id', 'fname', 'mname', 'lname')->get()->keyBy('id');
                foreach ($employeeIds as $key => $employeeId) {
                    $employee = $employees->get($employeeId);
                    if ($request->employee['working_days'][$key] + $request->employee['paid_leaves'][$key] + $request->employee['casual_leave'][$key] == $totalWorkingDays && $request->employee['paid_holidays'][$key] <= $paidHolidaysCount) {
                        $salary = new Salary;
                        $salary->employee_id = $employeeId;
                        // $salary->salary_date = Carbon::now()->subMonthNoOverflow()->endOfMonth()->toDateString(); // TODO:  Take confirmation.
                        $salary->salary_date = $this->salaryEndDate;
                        $salary->working_days = $request->employee['working_days'][$key];
                        $salary->paid_holidays = $request->employee['paid_holidays'][$key];
                        $salary->paid_leaves = $request->employee['paid_leaves'][$key];
                        $salary->casual_leave = $request->employee['casual_leave'][$key];
                        $salary->unsanction_leave = $request->employee['unsanction_leave'][$key] ?? 0;
                        $salary->late_count = $request->employee['late_count'][$key];
                        $salary->monthly_deduction = $request->employee['monthly_deduction'][$key] ?? 0;
                        $salary->other_amount = $request->employee['other_amount'][$key] ?? 0;
                        $salary->expense_amount = $request->employee['expense_amount'][$key] ?? 0;
                        $salary->incentives = $request->employee['incentives'][$key];
                        $salary->remarks = $request->employee['remarks'][$key];
                        $salary->total_days = $totalWorkingDays;
                        // Total Salary Calculation
                        $salaryBifurcation = $this->fetchSalaryBifurcation($employeeId, $salary->salary_date);
                        if ($salaryBifurcation == null) {
                            $salaryNotCreated[] = $employee->fullName;

                            continue;
                        }
                        $salary->fixed_salary = $salaryBifurcation->fixed_salary;
                        $salary->basic_salary = $salaryBifurcation->basic_salary;
                        $salary->hra = $salaryBifurcation->hra;
                        $salary->cc_allowance = $salaryBifurcation->cc_allowance;
                        $salary->special_allowance = $salaryBifurcation->special_allowance;
                        $salary->cnps = $salaryBifurcation->cnps;
                        $salary->tds = $salaryBifurcation->fixed_salary * ($salaryBifurcation->tds_percentage ?? 0) / 1200;
                        $salary->esi_employee = $salaryBifurcation->esi_employee;
                        $salary->esi_employer = $salaryBifurcation->esi_employer;
                        $salary->bonus = $salaryBifurcation->bonus;
                        $salary->gratuity = $salaryBifurcation->gratuity;
                        $calculationResult = $this->calculateSalary($salaryBifurcation, $salary, $totalWorkingDays);
                        $salary->pf_one = $calculationResult['pf_one'];
                        $salary->pf_two = $calculationResult['pf_two'];
                        $salary->statutory_fees = $calculationResult['statutory_fees'];
                        $salary->leave_deduction = $calculationResult['deductedLeaveAmount'];
                        $salary->total_salary = round($calculationResult['totalSalary'], 2);
                        if (! $salary->save()) {
                            $salaryNotCreated[] = $employee->fullName;
                        }
                    } else {
                        $salaryNotCreated[] = $employee->fullName;
                    }
                }

                return ApiPayload::result('message', 'Salary generated successfully');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Returns details for the selected salary record.
     *
     * @param  Salary  $salary
     * @return Response
     */
    public function view($id)
    {
        // code
    }

    /**
     * Loads the salary record for editing.
     *
     * @param  Salary  $salary
     * @return Response
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('salary_update')) {
            $salary = Salary::where('id', $id)->with(['employee' => function (Builder $query) {
                $query->select(['id', 'user_id', 'fname', 'mname', 'lname', 'employee_code'])->withSum(['Salaries as total_retention' => function (Builder $query) {
                    $query->where('status', '1')->whereNot('monthly_deduction', 0);
                }], 'monthly_deduction');
            }])->first();

            return compact('salary');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Updates the saved salary record.
     *
     * @param  Salary  $salary
     * @return Response
     */
    public function update(Request $request, $id)
    {
        $request->validate(['employee_id' => 'required|numeric', 'working_days' => 'required|numeric|min:0|max:31', 'paid_holidays' => 'required|numeric|min:0', 'paid_leaves' => 'required|numeric|min:0', 'casual_leave' => 'required|numeric|min:0', 'unsanctioned_leaves' => 'required|numeric|min:0', 'late_count' => 'required|numeric|min:0', 'monthly_deduction' => 'nullable|numeric', 'cnps' => 'nullable|numeric|min:0', 'incentives' => 'nullable|numeric|min:0', 'other_amount' => 'required|numeric', 'expense_amount' => 'required|numeric|min:0', 'remarks' => 'nullable']);
        if (auth()->user()->hasPermissionTo('salary_update')) {
            $salary = Salary::where('id', $id)->with('SalaryPayments:id,salary_id,paid_amount')->firstOrFail();
            [$month, $year] = $this->getSalaryDates(null, $salary);
            $totalWorkingDays = getTotalWorkingDaysOfMonth($month, $year, $this->salaryStartDate, $this->salaryEndDate);
            $paidHolidaysCount = getPaidHolidaysOfMonth($month, $year, $this->salaryStartDate, $this->salaryEndDate)['working'];
            $actualWorkingDays = $totalWorkingDays - $paidHolidaysCount;
            if ($request->working_days + $request->paid_leaves + $request->casual_leave == $actualWorkingDays && $request->paid_holidays <= $paidHolidaysCount) {
                $salaryBifurcation = $this->fetchSalaryBifurcation($request->employee_id, $salary->salary_date);
                if ($salaryBifurcation == null) {
                    return ApiPayload::result('error', 'Please create salary bifurcation for the employee before updating the salary.');
                }
                // Total salary calculation
                $calculationResult = $this->calculateSalary($salaryBifurcation, $request, $totalWorkingDays);
                // If updatedBalance if 0, it suggests that the salary is fully paid out, if more than 0
                // then it suggests that it's partially paid. Less than 0 suggests that paid out salary is
                // more than the amount being recorded. Return with error in such a case.
                $diffInAmount = $salary->total_salary - $calculationResult['totalSalary'];
                $balance = $salary->total_salary - $salary->SalaryPayments->sum->paid_amount;
                $updatedBalance = $balance - $diffInAmount;
                if ($updatedBalance < 0) {
                    return ApiPayload::result('error', 'Total salary being recorded is less than current salary payments. Please take necessary actions and retry.');
                }
                $salary->employee_id = $request->employee_id;
                $salary->monthly_deduction = $request->monthly_deduction ?? '0';
                $salary->paid_leaves = $request->paid_leaves;
                $salary->working_days = $request->working_days;
                $salary->other_amount = $request->other_amount;
                $salary->remarks = $request->remarks;
                $salary->unsanction_leave = $request->unsanctioned_leaves;
                $salary->casual_leave = $request->casual_leave;
                $salary->paid_holidays = $request->paid_holidays;
                $salary->late_count = $request->late_count;
                $salary->incentives = $request->incentives ?? '0';
                $salary->expense_amount = $request->expense_amount;
                // TODO - Create single function for salary calculation
                $salary->total_salary = round($calculationResult['totalSalary'], 2);
                $salary->leave_deduction = $calculationResult['deductedLeaveAmount'];
                $salary->fixed_salary = $salaryBifurcation->fixed_salary;
                $salary->tds = $request->tds;
                $salary->basic_salary = $salaryBifurcation->basic_salary;
                $salary->pf_one = $calculationResult['pf_one'];
                $salary->pf_two = $calculationResult['pf_two'];
                $salary->statutory_fees = $calculationResult['statutory_fees'];
                $salary->cnps = $request->cnps;
                $salary->hra = $salaryBifurcation->hra;
                $salary->cc_allowance = $salaryBifurcation->cc_allowance;
                $salary->special_allowance = $salaryBifurcation->special_allowance;
                $salary->esi_employee = $salaryBifurcation->esi_employee;
                $salary->esi_employer = $salaryBifurcation->esi_employer;
                $salary->bonus = $salaryBifurcation->bonus;
                $salary->gratuity = $salaryBifurcation->gratuity;
                if ($salary->update()) {
                    $this->updateSalaryPaidStatus($salary);

                    return ApiPayload::result('message', 'Salary Updated Successfully');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            } else {
                return ApiPayload::result('error', "TWD: {$actualWorkingDays} should be equal to the sum of WD: {$request->working_days}, PL: {$request->paid_leaves} and LWP: {$request->casual_leave}");
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Removes the selected salary record.
     *
     * @param  Salary  $salary
     * @return Response
     */
    public function destroy(Request $request)
    {
        if (auth()->user()->hasPermissionTo('salary_delete')) {
            $salary = Salary::where('id', $request->id)->first();
            if ($salary->delete()) {
                return ApiPayload::result('message', 'Salary delete successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Changes the status of the selected salary record.
     */
    public function toggleStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('salary_update')) {
            $salary = Salary::where('id', $request->id)->with('employee', 'SalaryPayments:id,salary_id,paid_amount')->first();
            $salary->status = $request->status;
            $salary->remarks = $request->remarks;
            if ($request->status == 1) {
                $isValidAmount = $this->checkAmountValidity($salary, $request->amount);
                if (! $isValidAmount) {
                    return response()->json(['error' => 'Total of previously paid salary and requested amount cannot exceed total salary amount, please check & retry.']);
                }
                $salary->paid_date = $request->date ?? Carbon::now();
            }
            if ($salary->update()) {
                $message = 'Status changed successfully.';
                if ($salary->status == 1) {
                    $this->createSalaryPaymentRecord($salary, $request);
                    $message = 'Salary marked as paid successfully.';
                    $activity = ['message' => 'Salary: Your salary has been credited to your account', 'type' => 'create', 'sender_id' => auth()->user()->id, 'receiver_id' => $salary->employee->user_id];
                    ActivityLog::dispatch($activity);
                }
                $this->updateSalaryPaidStatus($salary);

                return response()->json(['success' => $message, 'salary' => $salary]);
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return response()->json(['error' => 'Unauthorized Access']);
        }
    }

    // public function createPDF($id)
    // {
    //     // retreive all records from db
    //     $salary = Salary::where('id', $id)->first();
    //     $employee = Employee::where("id", $salary->employee_id)->first();
    //     // share data to view
    //     $pdf = PDF::loadView('backend.salary.pdf', \App\Services\Salaries\SalarySlip::data($employee, $salary));
    //     $month = Carbon::parse($salary->salary_date)->format('m');
    //     $year = Carbon::parse($salary->salary_date)->format('Y');
    //     // download PDF file with download method
    //     Storage::put('public/salary/' . $employee->fname . $employee->lname . $employee->employee_id . $month . $year . '_slip' . '.pdf', $pdf->output());
    // }
    /**
     * Filters salary records by the selected employee and payroll period.
     */
    public function filter(Request $request)
    {
        $monthNames = [];
        $years = [];
        $salaries = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthNames[] = date('F', mktime(0, 0, 0, $m, 1, date('Y')));
        }
        for ($i = 0; $i < 5; $i++) {
            $years[] = Carbon::now()->subYear($i)->format('Y');
        }
        $selectedYear = $request->year ?: Carbon::today()->format('Y');
        $month = $request->month ?: null;
        $filterStartDate = null;
        $filterEndDate = null;
        if ($month != null) {
            [$filterStartDate, $filterEndDate] = $this->getSalaryFilterDates($selectedYear, $month);
        }
        $status = $request->status == 4 ? null : $request->status;
        $selectedEmployee = $request->employee ?: null;
        if ($selectedEmployee != null && $status == null && $request->year == null && $month == null) {
            $salaries = Salary::where('employee_id', $selectedEmployee)->withSum('SalaryPayments as total_paid_amount', 'paid_amount')->get();
            $selectedYear = null;
        } elseif ($selectedEmployee != null && $status != null && $request->year == null && $month == null) {
            $salaries = Salary::where('employee_id', $selectedEmployee)->where('status', $status)->withSum('SalaryPayments as total_paid_amount', 'paid_amount')->get();
            $selectedYear = null;
        } elseif ($selectedEmployee != null && $month != null && $status != null && $selectedYear != null) {
            $salaries = Salary::whereBetween('salary_date', [$filterStartDate, $filterEndDate])->where('employee_id', $selectedEmployee)->where('status', $status)->withSum('SalaryPayments as total_paid_amount', 'paid_amount')->get();
        } elseif ($selectedYear != null && $status != null && $month == null) {
            $salaries = Salary::whereYear('salary_date', $selectedYear)->where('status', $status)->withSum('SalaryPayments as total_paid_amount', 'paid_amount')->get();
        } elseif ($month != null && $status != null) {
            $salaries = Salary::whereBetween('salary_date', [$filterStartDate, $filterEndDate])->where('status', $status)->withSum('SalaryPayments as total_paid_amount', 'paid_amount')->get();
        } elseif ($month == null && $status != null) {
            $salaries = Salary::whereYear('salary_date', $selectedYear)->where('status', $status)->withSum('SalaryPayments as total_paid_amount', 'paid_amount')->get();
        } elseif ($month != null && $status == null) {
            $salaries = Salary::whereBetween('salary_date', [$filterStartDate, $filterEndDate])->withSum('SalaryPayments as total_paid_amount', 'paid_amount')->get();
        } elseif ($selectedEmployee != null && $status != null) {
            $salaries = Salary::where('employee_id', $selectedEmployee)->where('status', $status)->withSum('SalaryPayments as total_paid_amount', 'paid_amount')->get();
        } elseif ($selectedEmployee != null && $selectedYear != null) {
            $salaries = Salary::whereYear('salary_date', $selectedYear)->where('employee_id', $selectedEmployee)->withSum('SalaryPayments as total_paid_amount', 'paid_amount')->get();
        } else {
            $salaries = Salary::whereYear('salary_date', $selectedYear)->withSum('SalaryPayments as total_paid_amount', 'paid_amount')->get();
        }
        if ($status == null) {
            $status = 4;
        }
        $bankSources = Dropdown::where('key', 'bank')->get();
        $employees = Employee::visible()->orderBy('fname', 'asc')->get();

        return compact('salaries', 'monthNames', 'years', 'month', 'selectedYear', 'status', 'employees', 'selectedEmployee', 'bankSources');
    }

    /**
     * Renders the selected employee salary slip as a PDF.
     */
    public function print($id)
    {
        // retrieve all records from db
        $salary = Salary::where('id', $id)->first();
        if ($salary) {
            $employee = Employee::where('id', $salary->employee_id)->visible()->first();
            // share data to view
            $pdf = Pdf::loadView('backend.salary.pdf', SalarySlip::data($employee, $salary));
            // download PDF file with download method
            $filename = 'Salary_Slip-'.Str::slug($employee->fullName, '_').'-'.$employee->uuid.'_'.Carbon::parse($salary->salary_date)->format('m').'_'.Carbon::parse($salary->salary_date)->format('Y').'.pdf';

            return $pdf->stream($filename);
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Builds the current view of employee salary retention deductions.
     */
    public function retentionReport()
    {
        $yearDropdown = [];
        $key = 0;
        $firstSalaryDate = Salary::where('status', '!=', '0')->min('salary_date');
        $startYear = is_string($firstSalaryDate) && strlen($firstSalaryDate) > 0 ? Carbon::parse($firstSalaryDate)->year : Carbon::today()->year;
        // Consider the first salary's year is 2021; it could be of Jan or Apr.
        // Considering Jan, the F.Y. would be 2020-2021, hence count starts from
        // a year back.
        for ($count = $startYear - 1; $count < Carbon::now()->format('Y') + 1; $count++) {
            $key++;
            $yearDropdown[$key] = $count;
        }
        $employees = Employee::visible()->selectEmployeeFields(['id', 'fname', 'mname', 'lname', 'employee_id', 'basic_salary', 'status', 'exit_status', 'resignation_date', 'resignation_acceptance_date'])->whereHas('Salaries', function (Builder $query) {
            $query->where('status', '!=', '0');
        })->with(['SalaryBifurcations' => function (Builder $query) {
            $query->where('valid_to', null)->select(['id', 'employee_id', 'basic_salary', 'valid_to'])->latest();
        }])->withSum(['Salaries as total_monthly_deduction' => function (Builder $query) {
            $query->where('status', '!=', '0')->whereNot('monthly_deduction', 0);
        }], 'monthly_deduction')->get();
        $totalRetainedAmount = $employees->sum->total_monthly_deduction;
        $employees->each(function (Employee $employee) {
            $existingSalaryBifurcation = $employee->SalaryBifurcations->first();
            $employee->pending_retention_amount = $existingSalaryBifurcation ? $existingSalaryBifurcation->basic_salary * 2.5 - $employee->total_monthly_deduction : null;
        });

        return compact('employees', 'totalRetainedAmount', 'yearDropdown');
    }

    /**
     * Loads the employee's retention deductions for the requested period.
     */
    public function fetchRetentions(Request $request)
    {
        $retentions = Salary::where('employee_id', $request->employee_id)->where('status', '!=', '0')->where('monthly_deduction', '!=', '0');
        if ($request->year) {
            $selectedStartYear = (int) $request->year;
            $selectedEndYear = $selectedStartYear + 1;
            $startOfYear = Carbon::parse("{$selectedStartYear}-04-01 00:00:00");
            $endOfYear = Carbon::parse("{$selectedEndYear}-03-31 23:59:59");
            $retentions = $retentions->whereBetween('salary_date', [$startOfYear, $endOfYear]);
        }
        $retentions = $retentions->select(['id', 'employee_id', 'status', 'monthly_deduction', 'salary_date', 'created_at'])->latest()->get();

        return response()->json(['retentions' => $retentions], 200);
    }

    /**
     * Totals payroll attendance from the employee's half-day and full-day attendance logs.
     */
    private function getEmployeePresents($employeeId, $month, $year)
    {
        // $totalHalves = AttendanceLog::where('user_id', $employeeId)->whereMonth('date', $month)->whereYear('date', $year)->sum("is_half");
        $totalHalves = AttendanceLog::where('user_id', $employeeId)->whereBetween('date', [$this->salaryStartDate, $this->salaryEndDate])->sum('is_half');
        $totalPresents = $totalHalves / 2;

        return $totalPresents;
    }

    /**
     * Counts late attendance entries for the active payroll cycle.
     */
    private function getEmployeeLates($employeeId, $month, $year)
    {
        $totalLateCounts = 0;
        // $totalLates = AttendanceLog::where('user_id', $employeeId)->whereMonth('date', $month)->whereYear('date', $year)->get()->sum("is_late");
        $totalLates = AttendanceLog::where('user_id', $employeeId)->whereBetween('date', [$this->salaryStartDate, $this->salaryEndDate])->get()->sum('is_late');
        if ((int) $totalLates / 4 == 1) {
            $totalLateCounts = 1;
        } elseif ((int) $totalLates / 4 > 1) {
            $totalLateCounts = 1 + (int) ($totalLates - 4) / 2;
        }

        return $totalLateCounts;
    }

    /**
     * Get all approved but unpaid expenses till the date of salary cycle end.
     */
    private function getEmployeeApprovedMonthlyExpense($employeeId, $month, $year)
    {
        // $monthlyTotalExpense = 0;
        // $employeeExpenses = Expense::where('employee_user_id', $employeeId)->whereMonth('date', $month)->whereYear('date', $year)->where('status', '1')->get();
        $monthlyTotalExpense = Expense::where('employee_user_id', $employeeId)->where('date', '<=', $this->salaryEndDate)->where('status', '1')->sum('total_amount');

        // foreach ($employeeExpenses as $expense) {
        // 	$monthlyTotalExpense += $expense->total_amount;
        // }
        return $monthlyTotalExpense;
    }

    /**
     * Totals the employee's retention deductions from salary records included in payroll.
     */
    private function getRetentionTillDate($employeeId)
    {
        return Salary::where('employee_id', $employeeId)->where('status', '!=', '0')->sum('monthly_deduction');
    }

    /**
     * Uses multiple salary breakdown records as the payroll indicator of a previous salary revision.
     */
    private function getPromotionStatus($employeeId)
    {
        return SalaryBifurcation::where('employee_id', $employeeId)->count() > 1 ? true : false;
    }

    /**
     * Exports salary records using the selected employee and date filters.
     */
    public function downloadReport(Request $request)
    {
        $salaries = [];
        if ($request->year) {
            $selectedYear = $request->year;
        } else {
            $selectedYear = Carbon::now()->format('Y');
        }
        if ($request->month) {
            $month = $request->month;
        } else {
            $month = null;
        }
        if ($request->status == 4) {
            $status = null;
        } else {
            $status = $request->status;
        }
        if ($request->employee) {
            $selectedEmployee = $request->employee;
        } else {
            $selectedEmployee = null;
        }
        if ($selectedEmployee != null && $month == null && $status == null && $request->year == null) {
            $salaries = Salary::where('employee_id', $selectedEmployee)->get();
            $selectedYear = null;
        } elseif ($selectedEmployee != null && $month == null && $status != null && $request->year == null) {
            $salaries = Salary::where('employee_id', $selectedEmployee)->where('status', $status)->get();
            $selectedYear = null;
        } elseif ($selectedEmployee != null && $month != null && $status != null && $selectedYear != null) {
            $salaries = Salary::whereYear('salary_date', $selectedYear)->whereMonth('salary_date', $month)->where('employee_id', $selectedEmployee)->where('status', $status)->get();
        } elseif ($month != null && $status != null) {
            $salaries = Salary::whereYear('salary_date', $selectedYear)->whereMonth('salary_date', $month)->where('status', $status)->get();
        } elseif ($month == null && $status != null) {
            $salaries = Salary::whereYear('salary_date', $selectedYear)->where('status', $status)->get();
        } elseif ($month != null && $status == null) {
            $salaries = Salary::whereYear('salary_date', $selectedYear)->whereMonth('salary_date', $month)->get();
        } elseif ($selectedEmployee != null && $status != null) {
            $salaries = Salary::where('employee_id', $selectedEmployee)->where('status', $status)->get();
        } elseif ($selectedEmployee != null && $selectedYear != null) {
            $salaries = Salary::whereYear('salary_date', $selectedYear)->where('employee_id', $selectedEmployee)->get();
        } else {
            $salaries = Salary::whereYear('salary_date', $selectedYear)->get();
        }
        if ($status == null) {
            $status = 4;
        }
        $filename = 'SalaryReport.xlsx';
        if (count($salaries) > 0 && $month && $selectedYear) {
            if ($salaries[0]->salary_date) {
                $filename = Carbon::parse($salaries[0]->salary_date)->format('MY').'SalaryReport.xlsx';
            }
        }

        return Excel::download(new SalaryExport($salaries), $filename);
    }

    /**
     * Loads the employee and period options used for historical salary entry.
     */
    public function oldSalaryCreate()
    {
        if (auth()->user()->hasPermissionTo('salary_create')) {
            $employees = Employee::working()->orderBy('fname', 'asc')->get();
            $monthNames = [];
            $years = [];
            $status = 4;
            for ($m = 1; $m <= 12; $m++) {
                $monthNames[] = date('F', mktime(0, 0, 0, $m, 1, date('Y')));
            }
            for ($i = 0; $i < 5; $i++) {
                $years[] = Carbon::now()->subYear($i)->format('Y');
            }
            $old = 1;

            return compact('old', 'employees', 'monthNames', 'years');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Builds the retention report for the selected April-to-March financial year.
     */
    public function filterRetentionReport(Request $request)
    {
        $selectedStartYear = (int) $request->year;
        $selectedEndYear = $selectedStartYear + 1;
        $startOfYear = Carbon::parse("{$selectedStartYear}-04-01 00:00:00");
        $endOfYear = Carbon::parse("{$selectedEndYear}-03-31 23:59:59");
        $employees = Employee::visible()->select(['id', 'fname', 'mname', 'lname', 'employee_code'])->whereHas('Salaries', function (Builder $query) use ($startOfYear, $endOfYear) {
            $query->whereBetween('salary_date', [$startOfYear, $endOfYear])->where('status', '!=', '0')->whereNot('monthly_deduction', 0);
        })->with(['SalaryBifurcations' => function (Builder $query) {
            $query->where('valid_to', null)->select(['id', 'employee_id', 'basic_salary', 'valid_to'])->latest();
        }])->withSum(['Salaries as total_monthly_deduction' => function (Builder $query) use ($startOfYear, $endOfYear) {
            $query->whereBetween('salary_date', [$startOfYear, $endOfYear])->where('status', '!=', '0')->whereNot('monthly_deduction', 0);
        }], 'monthly_deduction')->get();
        $totalRetainedAmount = $employees->sum->total_monthly_deduction;
        $employees->each(function (Employee $employee) {
            $latestSalaryBifurcation = $employee->SalaryBifurcations->first();
            $employee->pending_retention_amount = $latestSalaryBifurcation ? $latestSalaryBifurcation->basic_salary * 2.5 - $employee->total_monthly_deduction : null;
        });

        return response()->json(['employees' => $employees, 'total_retained_amount' => $totalRetainedAmount], 200);
    }

    /**
     * Finds the effective salary breakdown for the employee and payroll month.
     */
    private function fetchSalaryBifurcation($employeeId, $salaryDate)
    {
        // Parse the salary date
        $salaryDate = Carbon::parse($salaryDate);
        // 15th (of the cycle end month) will be considered to fetch salary bifurcation
        $date = Carbon::create($salaryDate->year, $salaryDate->month, 15)->toDateString();
        // Retrieve salary bifurcations for the employee, ordered by valid_from
        /** @var SalaryBifurcation|null */
        $salaryBifurcation = SalaryBifurcation::with('master:id,pf_type,pf_percentage,employment_type')->where('employee_id', $employeeId)->where(function ($query) use ($date) {
            $query->where('valid_to', '>=', $date)->orWhereNull('valid_to');
        })->where('valid_from', '<=', $date)->latest('id')->first();

        // returns null if no record is found
        return $salaryBifurcation;
    }

    /**
     * Calculates payroll earnings and deductions from compensation, attendance, leave, and provident fund inputs.
     */
    private function calculateSalary($salaryBifurcation, $request, $totalDays)
    {
        $baseSalary = $salaryBifurcation->gross_salary ?? $salaryBifurcation->fixed_salary;
        // Total Earnings: monthly Gross Salary + statutory bonus + discretionary incentives + additions + expense reimbursement + gratuity
        $generatedAmount = $baseSalary + ($salaryBifurcation->bonus ?? 0) + ($salaryBifurcation->gratuity ?? 0) + ($request->incentives ?? 0) + ($request->other_amount ?? 0) + ($request->expense_amount ?? 0);
        // Deductions for Unsanctioned Leaves and Lates only (if needed for old references)
        $deductedAmount = $baseSalary * (($request->unsanctioned_leaves ?? 0) * 0.5 + ($request->late_count ?? 0)) / $totalDays;
        // Total Leaves Deduction (LWP + Unsanctioned + Lates)
        $deductedLeaveAmount = $baseSalary * (($request->unsanctioned_leaves ?? 0) * 0.5 + ($request->late_count ?? 0) + ($request->casual_leave ?? 0)) / $totalDays;
        $otherAmounts = $request->monthly_deduction ?? 0;
        $pf = app(SalaryCalculationService::class)->calculateProratedPf($salaryBifurcation, $request->casual_leave ?? 0, $totalDays);
        $pfEmployee = $pf['pf_one'];
        $esiEmployee = $salaryBifurcation->esi_employee ?? 0;
        $tds = $request->tds ?? 0;
        $cnps = $request->cnps ?? 0;
        // Total Deductions = Leaves Deduction + PF Employee + ESI Employee + monthly_deduction + TDS
        $totalDeductions = $deductedLeaveAmount + $pfEmployee + $esiEmployee + $otherAmounts + $tds;
        $totalSalary = $generatedAmount - $totalDeductions;

        return ['generatedAmount' => $generatedAmount, 'deductedAmount' => $deductedAmount, 'deductedLeaveAmount' => $deductedLeaveAmount, 'pf_one' => $pf['pf_one'], 'pf_two' => $pf['pf_two'], 'statutory_fees' => $pf['statutory_fees'], 'totalSalary' => $totalSalary];
    }

    /**
     * Sets $salaryStartDate & $salaryEndDate as per the request/salary if passed. Uses default date calculation otherwise.
     */
    private function getSalaryDates(?Request $request = null, ?Salary $salary = null)
    {
        if ($request) {
            if ($request->is_old || $request->month && $request->year) {
                $date = Carbon::parse($request->month.'/01/'.$request->year);
                // * To be used when creating older salaries.
                // If requested month & year are before 01st May, 2024,
                // we need to get the dates in effect at that time.
                if ($date->isBefore('2024-05-01')) {
                    return $this->getOldSalaryCycleDates($date);
                }
            } else {
                goto defaultDateCalculation;
            }
        } elseif ($salary) {
            $date = Carbon::parse($salary->salary_date);
            // * To be used when editing salaries.
            // As per previous salary cycle, salary_date was stored
            // as last of month. Therefore, when editing such salaries,
            // we need to get the older cycle dates.
            if ($date->isLastOfMonth()) {
                return $this->getOldSalaryCycleDates($date);
            }
        } else {
            defaultDateCalculation:
            $current = Carbon::now();
            $clonedToday = clone $current;
            $day = $current->day;
            if ($day >= 1 && $day <= 14) {
                $date = $current->subMonthNoOverflow();
            } elseif ($day >= 15 && $day <= $clonedToday->endOfMonth()->day) {
                $date = clone $current;
            }
        }
        $month = $date->format('m');
        $year = $date->format('Y');
        $salaryEndDate = Carbon::createFromFormat('Y-m-d H:i:s', "{$year}-{$month}-15 23:59:59");
        $salaryEndMonth = $salaryEndDate->format('m');
        $salaryStartMonth = $salaryEndMonth > 1 ? $salaryEndMonth - 1 : 12;
        $salaryStartYear = $salaryStartMonth == 12 ? $year - 1 : $year;
        $salaryStartDate = Carbon::createFromFormat('Y-m-d H:i:s', "{$salaryStartYear}-{$salaryStartMonth}-16 00:00:00");
        $this->salaryStartDate = $salaryStartDate;
        $this->salaryEndDate = $salaryEndDate;
        $this->salaryPeriod = CarbonPeriod::create($salaryStartDate, $salaryEndDate);

        return [$month, $year];
        // TODO: Remove after depedencies are removed.
    }

    /**
     * Derives the start and end dates for historical payroll entry and sets the calculation period.
     */
    private function getOldSalaryCycleDates(?Carbon $date = null)
    {
        $this->salaryEndDate = $date->endOfMonth();
        $this->salaryStartDate = (clone $date)->startOfMonth();
        $this->salaryPeriod = CarbonPeriod::create($this->salaryStartDate, $this->salaryEndDate);

        return [$this->salaryEndDate->format('m'), $this->salaryEndDate->format('Y')];
    }

    /**
     * Calculates the dates used to load the initial payroll listing.
     */
    private function getSalaryIndexDates()
    {
        $requested = Carbon::now();
        $clonedRequest = clone $requested;
        if ($requested->day >= 1 && $requested->day <= 10) {
            $monthsPrior = $clonedRequest->subMonthsNoOverflow(2);
        } else {
            $monthsPrior = $clonedRequest->subMonthNoOverflow();
        }
        $dataStartMonth = $monthsPrior->format('m');
        $dataStartYear = $monthsPrior->format('Y');
        $dataStartDate = Carbon::createFromFormat('Y-m-d H:i:s', "{$dataStartYear}-{$dataStartMonth}-16 00:00:00");
        $dataEndDate = (clone $dataStartDate)->addMonthNoOverflow()->subDay()->endOfDay();

        return [$dataStartDate, $dataEndDate];
    }

    /**
     * Converts month and year selections into start and end dates for payroll queries.
     */
    private function getSalaryFilterDates($year, $month)
    {
        $dataStartMonth = $month - 1 < 1 ? 12 : $month - 1;
        $dataStartYear = $dataStartMonth == 12 ? $year - 1 : $year;
        $filterStartDate = Carbon::createFromFormat('Y-m-d H:i:s', "{$dataStartYear}-{$dataStartMonth}-16 00:00:00");
        $filterEndDate = (clone $filterStartDate)->addMonthNoOverflow()->subDay()->endOfDay();

        return [$filterStartDate, $filterEndDate];
    }

    /**
     * Creates a SalaryPayment record against the Salary marked as paid.
     */
    private function createSalaryPaymentRecord(Salary $salary, Request $request): void
    {
        $salaryPayment = new SalaryPayment(['salary_id' => $salary->id, 'bank_id' => $request->bank_id, 'paid_amount' => $request->amount, 'remarks' => $request->remarks, 'payment_date' => $salary->paid_date]);
        $salaryPayment->save();
    }

    /**
     * Updates the is_fully_paid attribute of Salary model instance based on
     * all related SalaryPayment records.
     */
    private function updateSalaryPaidStatus(Salary $salary): void
    {
        $salary->refresh();
        $totalPaidAmount = $salary->SalaryPayments->sum->paid_amount;
        if (floatsAreEqual($salary->total_salary, $totalPaidAmount)) {
            $salary->is_fully_paid = true;
        } else {
            $salary->is_fully_paid = false;
        }
        $salary->save();
        // Set an attribute total_paid_amount to be used in data
        // being sent to the front.
        $salary->total_paid_amount = $totalPaidAmount;
    }

    /**
     * Checks if the total salary is more or equal to sum of paid-out salaries &
     * requested amount, returns true in this case, otherwise false.
     */
    private function checkAmountValidity(Salary $salary, ?float $requestedAmount): bool
    {
        $totalPaidAmount = $salary->SalaryPayments->sum->paid_amount;

        return $salary->total_salary > $totalPaidAmount + $requestedAmount || floatsAreEqual($salary->total_salary, $totalPaidAmount + $requestedAmount);
    }

    /**
     * Lists recorded payments for the selected salary with bank and employee information.
     */
    public function fetchSalaryPayments(Request $request)
    {
        /** @var Salary|null */
        $salary = Salary::where('id', $request->id)->with('SalaryPayments.Bank:id,value', 'employee:id,fname,mname,lname')->first();
        if (is_null($salary)) {
            return response()->json(['error' => 'Salary record does not exist, please check & retry.']);
        }

        return response()->json(['success' => 'Salary payments fetched successfully.', 'data' => $salary]);
    }

    /**
     * Removes a salary payment and reconciles the salary's payment state.
     */
    public function deleteSalaryPayment($id)
    {
        /** @var SalaryPayment|null */
        $salaryPayment = SalaryPayment::where('id', $id)->first();
        if (! $salaryPayment) {
            return response()->json(['error' => 'Salary payment record does not exist, please check & retry.']);
        }
        $salary = Salary::where('id', $salaryPayment->salary_id)->with('SalaryPayments:id,salary_id,paid_amount', 'employee:id,fname,mname,lname')->first();
        $salaryPayment->delete();
        $this->updateSalaryPaidStatus($salary);

        return response()->json(['success' => 'Salary payment record deleted successfully.', 'data' => $salary]);
    }

    /**
     * Checks if an AttendanceLog record exists on the date of an unsanctioned
     * leave. If such a record is found, marked as absent and the model is returned
     * along with true. Otherwise, false & null is returned.
     */
    private function checkForAttendanceFraud(Leave $unsanctionedLeave)
    {
        /** @var AttendanceLog|null */
        $attendanceLog = AttendanceLog::where('user_id', $unsanctionedLeave->user_id)->whereDate('date', $unsanctionedLeave->date)->first();
        if (is_null($attendanceLog)) {
            return [false, null];
        }
        $attendanceLog->is_half = 0;
        $attendanceLog->save();

        return [true, $attendanceLog];
    }

    /**
     * Creates a FraudActivity instance against an AttendanceLog record.
     */
    private function createFraudActivity(AttendanceLog $attendanceLog)
    {
        $date = Carbon::parse($attendanceLog->date)->format('d F Y');
        $fraudActivity = new FraudActivity(['user_id' => $attendanceLog->user_id, 'remarks' => "An attendance log for Date: {$date} found on which unsanctioned leave is applied."]);
        $fraudActivity->save();
    }

    /**
     * Download salary bank sheet export as an Excel file.
     *
     * @return Response
     */
    public function bankSheetExport(Request $request)
    {
        $month = $request->month;
        $year = $request->year;
        $query = Salary::where('status', 3);
        [$dataStartDate, $dataEndDate] = $this->getSalaryIndexDates();
        if (! $month) {
            $month = $dataEndDate->month;
        }
        if (! $year) {
            $year = $dataEndDate->year;
        }
        if (! empty($year)) {
            $query->whereYear('salary_date', $year);
        }
        if (! empty($month) && ! empty($year)) {
            [$startDate, $endDate] = $this->getSalaryFilterDates($year, $month);
            $query->whereBetween('salary_date', [$startDate, $endDate]);
        }
        $salaries = $query->with(['employee'])->get()->sortBy('salary_date');
        if ($salaries->isEmpty()) {
            return ApiPayload::result('error', 'No approved salaries found');
        }

        return Excel::download(new BankSheetExport($salaries), 'bank_sheet_export.csv', \Maatwebsite\Excel\Excel::CSV);
    }
}
