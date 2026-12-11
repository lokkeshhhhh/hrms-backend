<?php

// * USE "./vendor/bin/pint app/Http/Controllers/LeaveQuotaController.php" for formatting. Always format before committing.

namespace App\Services\Leaves;

use App\Models\Employee;
use App\Models\LeaveLog;
use App\Models\LeaveQuota;
use App\Models\LeaveType;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class LeaveQuotaService
{
    /**
     * Display leave quotas for all active employees.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('leave_quota.read')) {
            $employees = Employee::where('status', 1)->where('is_hidden', 0)->where('is_suspended', 0)->select('id', 'fname', 'mname', 'lname', 'employee_id')->get();
            $leaveQuotas = LeaveQuota::whereIn('employee_id', $employees->pluck('id')->toArray())->get()->groupBy(['employee_id', 'leave_type_id'])->all();
            $leaveTypes = LeaveType::where('status', 1)->select('id', 'name')->toBase()->get();

            return compact('leaveQuotas', 'leaveTypes', 'employees');
        }

        return ApiPayload::result('error', 'Unauthorised Access');
    }

    /**
     * Show form to create leave quotas for employees.
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('leave_quota.create')) {
            $employees = Employee::where(function ($query) {
                $query->where('is_hidden', 0)->where('status', 1)->where('is_suspended', 0);
            })->select('id', 'fname', 'mname', 'lname', 'employee_id', 'is_probation', 'appointment_date', 'resignation_date', 'resignation_acceptance_date', 'deboarding_date')->oldest('fname')->get();
            $canAssignAllLeaves = auth()->user()->hasPermissionTo('leave_type.admin_only');
            $leaveTypes = LeaveType::where('status', 1)->select('id', 'name');
            if (! $canAssignAllLeaves) {
                $leaveTypes->where('is_admin_only', 0);
            }
            $leaveTypes = $leaveTypes->toBase()->get();

            return compact('employees', 'leaveTypes');
        }

        return ApiPayload::result('error', 'Unauthorised Access');
    }

    /**
     * Store leave quotas for selected employees and leave types.
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('leave_quota.create')) {
            $leavesQuotas = LeaveQuota::all();
            $leaveQuotaCount = 0;
            $leaveLogCount = 0;
            // $request->employees contains an array of employee_ids
            foreach ($request->employees as $employee) {
                // $request->types contains an array of leave_type_ids, at present: Paid (1), Casual (2), W.F.H (3).
                foreach ($request->types as $key => $type) {
                    // check for leave type if the id is valid
                    $leaveType = LeaveType::find($type);
                    if (! $leaveType) {
                        return ApiPayload::result('error', 'Invalid leave types. Please check and retry.');
                    }
                    // validate admin only leave types
                    if ($leaveType->is_admin_only && ! auth()->user()->hasPermissionTo('leave_type.admin_only')) {
                        return ApiPayload::result('error', 'You do not have the permission to assign quota for leave type: '.$leaveType->name.'. Please check and retry.');
                    }
                    // skip all operations if quantity for current type is zero
                    if ($request->qtys[$key] == 0) {
                        continue;
                    }
                    $leaveQuotaCount += 1;
                    // increment count of leavequota to be saved.
                    // 1. Find current employee's first leave quota of the current type.
                    $leaveQuota = $leavesQuotas->where('employee_id', $employee)->where('leave_type_id', $type)->first();
                    if ($leaveQuota) {
                        // 2. If found, depending on the transaction type ('credit'/'debit), increase the relevant quota.
                        if ($request->transaction_type == 'credit') {
                            $leaveQuota->credit += $request->qtys[$key];
                        } else {
                            $leaveQuota->debit += $request->qtys[$key];
                        }
                        // 3. Update the quota and create a LeaveLog only if quantity for the current leave type is more than zero.
                        if ($leaveQuota->save()) {
                            // decrement count on quota save and increment count for log to be created.
                            $leaveQuotaCount -= 1;
                            $leaveLogCount += 1;
                            $leaveQuota->load('leave:id,name');
                            $remarks = $request->qtys[$key].' '.$leaveQuota->leave->name.' leave(s) '.($request->transaction_type == 'credit' ? 'credited' : 'debited').'. Remarks: '.(strlen(trim($request->remarks)) > 0 ? trim($request->remarks) : 'N/A');
                            $saved = $this->createLeaveLog($employee, $type, $leaveQuota, $request->qtys[$key], $remarks, strtolower($request->transaction_type) == 'credit');
                            if ($saved) {
                                $leaveLogCount -= 1;
                            }
                            // decrement leavelog count on save.
                        }
                    } else {
                        // 4. If quota does not exist, create a new one for the current type and repeat steps 2 & 3.
                        $leaveQuota = new LeaveQuota;
                        $leaveQuota->employee_id = $employee;
                        $leaveQuota->leave_type_id = $type;
                        if ($request->transaction_type == 'credit') {
                            $leaveQuota->credit = $request->qtys[$key];
                        } else {
                            $leaveQuota->debit = $request->qtys[$key];
                        }
                        if ($leaveQuota->save()) {
                            // decrement count on quota save and increment count for log to be created.
                            $leaveQuotaCount -= 1;
                            $leaveLogCount += 1;
                            $leaveQuota->load('leave:id,name');
                            $remarks = $request->qtys[$key].' '.$leaveQuota->leave->name.' leave(s) '.($request->transaction_type == 'credit' ? 'credited' : 'debited').'. Remarks: '.(strlen(trim($request->remarks)) > 0 ? trim($request->remarks) : 'N/A');
                            $saved = $this->createLeaveLog($employee, $type, $leaveQuota, $request->qtys[$key], $remarks, strtolower($request->transaction_type) == 'credit');
                            if ($saved) {
                                $leaveLogCount -= 1;
                            }
                            // decrement leavelog count on save.
                        }
                    }
                }
            }
            if ($leaveLogCount != 0 || $leaveQuotaCount != 0) {
                return ApiPayload::result('error', $leaveLogCount != 0 ? 'Error creating leave quota log(s).' : 'Error assigning leave(s).');
            }

            return ApiPayload::result('message', 'Leaves assigned successfully');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function leaveQuotaReset(Request $request)
    {
        if (auth()->user()->can('leave_quota.reset')) {
            try {
                DB::beginTransaction();
                $leaveQuota = LeaveQuota::get();
                $startYear = date('m') >= 4 ? date('Y') : date('Y') - 1;
                $endYear = $startYear + 1;
                $startDate = Carbon::parse($startYear.'-04-01')->format('Y');
                $endDate = Carbon::parse($endYear.'-03-31')->format('y');
                $fy = $startDate.'-'.$endDate;
                $remarks = 'Quota reset for new FY- '.$fy;
                foreach ($leaveQuota as $key => $quota) {
                    $credit = $quota->credit;
                    $debit = $quota->debit;
                    if ($credit == 0 && $debit == 0) {
                        continue;
                    }
                    if ($quota->leave_type_id == config('variable.paid_leave_type_id')) {
                        $newCredit = $credit - $debit;
                        $creditLog = new LeaveLog;
                        $creditLog->assigner_id = auth()->user()->id;
                        $creditLog->employee_id = $quota->employee_id;
                        $creditLog->leave_type_id = $quota->leave_type_id;
                        $creditLog->debit = 0;
                        $creditLog->is_credit = 1;
                        $creditLog->remarks = $remarks;
                        $debitLog = new LeaveLog;
                        $debitLog->assigner_id = auth()->user()->id;
                        $debitLog->employee_id = $quota->employee_id;
                        $debitLog->leave_type_id = $quota->leave_type_id;
                        $debitLog->debit = 0;
                        $debitLog->count = -$debit;
                        $debitLog->is_credit = 0;
                        $debitLog->remarks = $remarks;
                        if ($newCredit >= 0) {
                            // reset leave quota, max credits- 6
                            $quota->credit = $newCredit > 6 ? 6 : $newCredit;
                            $quota->debit = 0;
                            $quota->update();
                            $creditLog->credit = $newCredit > 6 ? 6 : $newCredit;
                            $debitLog->credit = $newCredit > 6 ? 6 : $newCredit;
                            $creditLog->count = $newCredit > 6 ? 6 - $credit : -$debit;
                        } else {
                            // reset leave quota
                            $quota->credit = $newCredit;
                            $quota->debit = 0;
                            $quota->update();
                            $creditLog->credit = $newCredit;
                            $debitLog->credit = $newCredit;
                            $creditLog->count = -$debit;
                        }
                        if ($credit != $quota->credit) {
                            $creditLog->save();
                        }
                        if ($debit != 0) {
                            $debitLog->save();
                        }
                    } else {
                        // reset leave quota
                        $quota->credit = 0;
                        $quota->debit = 0;
                        $quota->update();
                        // create credit log
                        if ($credit != 0) {
                            $this->createLeaveLog($quota->employee_id, $quota->leave_type_id, $quota, -$credit, $remarks, 1);
                        }
                        // create credit log
                        if ($debit != 0) {
                            $this->createLeaveLog($quota->employee_id, $quota->leave_type_id, $quota, -$debit, $remarks, 0);
                        }
                    }
                }
                DB::commit();

                return ApiPayload::result('success', 'Leave quota reset successful');
            } catch (\Throwable $th) {
                DB::rollBack();

                return ApiPayload::exception($th);
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    private function createLeaveLog(int $employeeId, int $leaveTypeId, LeaveQuota $leaveQuota, float $count, string $remarks, bool $isCredit = false)
    {
        $leaveLog = new LeaveLog;
        $leaveLog->assigner_id = auth()->user()->id;
        $leaveLog->employee_id = $employeeId;
        $leaveLog->leave_type_id = $leaveTypeId;
        $leaveLog->debit = $leaveQuota->debit;
        $leaveLog->credit = $leaveQuota->credit;
        $leaveLog->count = $count;
        $leaveLog->is_credit = $isCredit;
        $leaveLog->remarks = $remarks;

        return $leaveLog->save();
    }

    public function leaveQuotaLog()
    {
        if (auth()->user()->hasPermissionTo('leave_quota.log')) {
            $start = now()->month >= 4 ? now()->startOfYear()->addMonths(3) : now()->subYear()->startOfYear()->addMonths(3);
            $end = now();
            $employees = Employee::where('status', 1)->where('is_hidden', 0)->get();
            $leaveQuotaLogs = LeaveLog::whereBetween('created_at', [$start, $end])->latest('created_at')->get();
            $leaveTypes = LeaveType::where('status', 1)->select('id', 'name')->toBase()->get();
            $leaveTypeId = '';

            return compact('leaveQuotaLogs', 'employees', 'leaveTypes', 'leaveTypeId', 'start', 'end');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    public function monthlyLeaveQuota($role)
    {
        try {
            abort_if(auth()->user()->cannot('leave_quota.create'), 403, 'Unauthorized access.');
            abort_if(! in_array($role, ['employee', 'intern', 'contract-hiree']), 400, 'Leave Quota not available for given role.');
            $employeesQuery = Employee::query();
            if ($role == 'employee') {
                $rolesToCheckFor = array_map('intval', array_filter([config('variable.employee_role_id'), Role::where('name', 'manager')->first()?->id]));
                $employeesQuery = $employeesQuery->where(function ($query) use ($rolesToCheckFor) {
                    $query->whereIn('role_id', $rolesToCheckFor);
                });
            } elseif ($role == 'intern') {
                $employeesQuery = $employeesQuery->where('role_id', config('variable.intern_role_id'));
            } else {
                $employeesQuery = $employeesQuery->where('role_id', config('variable.contract_employee_role_id'));
            }
            $employees = $employeesQuery->where(function ($query) {
                $query->where('status', '1')->where('is_suspended', 0)->where('is_hidden', 0);
            })->select('id', 'fname', 'mname', 'lname', 'is_wfh', 'employee_id', 'is_probation', 'appointment_date', 'resignation_date', 'resignation_acceptance_date', 'deboarding_date')->oldest('fname')->get();
            $canAssignAllLeaves = auth()->user()->hasPermissionTo('leave_type.admin_only');
            $leaveTypes = LeaveType::where('status', 1)->select(['id', 'name', 'employee_monthly_quota', 'contract_hiree_monthly_quota', 'intern_monthly_quota']);
            if (! $canAssignAllLeaves) {
                $leaveTypes->where('is_admin_only', 0);
            }
            $leaveTypes = $leaveTypes->toBase()->get();
            $quotaColumn = match ($role) {
                'employee' => 'employee_monthly_quota',
                'intern' => 'intern_monthly_quota',
                'contract-hiree' => 'contract_hiree_monthly_quota',
            };
            $defaultQuotas = $employees->mapWithKeys(function (Employee $employee) use ($leaveTypes, $quotaColumn) {
                return [$employee->id => $leaveTypes->mapWithKeys(function ($leaveType) use ($employee, $quotaColumn) {
                    $blocked = in_array($leaveType->name, ['Paid', 'Work From Home'], true)
                        && ($employee->is_probation || $employee->is_serving_notice_period);
                    $alreadyWorkingFromHome = $employee->is_wfh == 1
                        && $leaveType->id == config('variable.work_from_home_type_id');

                    return [$leaveType->id => $blocked || $alreadyWorkingFromHome ? 0 : $leaveType->{$quotaColumn}];
                })];
            });

            return compact('employees', 'leaveTypes', 'role', 'defaultQuotas');
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    public function storeMonthlyLeave(Request $request)
    {
        if (! auth()->user()->hasPermissionTo('leave_quota.create')) {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
        if (! is_array($request->employees)) {
            return ApiPayload::result('error', 'Malformed data. Please retry.');
        }
        $leaveQuotas = LeaveQuota::with('leave')->get();
        // Get all leave_quotas
        $leaveQuotaCount = 0;
        $leaveLogCount = 0;
        // $request->employees contains list of employee IDs.
        foreach ($request->employees as $key => $employeeId) {
            // $request->count contains list of indexed arrays, with indexes being leave_type_id and arrays of leave count for each type for each employee
            foreach ($request->count as $leaveTypeId => $countArray) {
                // check for leave type if the id is valid
                $leaveType = LeaveType::find($leaveTypeId);
                if (! $leaveType) {
                    return ApiPayload::result('error', 'Invalid leave types. Please check and retry.');
                }
                // validate admin only leave types
                if ($leaveType->is_admin_only && ! auth()->user()->hasPermissionTo('leave_type.admin_only')) {
                    return ApiPayload::result('error', 'You do not have the permission to assign quota for leave type: '.$leaveType->name.'. Please check and retry.');
                }
                // skip iteration for current leave type if count is zero.
                if ($countArray[$key] == 0) {
                    continue;
                }
                $leaveQuotaCount += 1;
                /** @var LeaveQuota|null */
                $leaveQuota = $leaveQuotas->where('employee_id', $employeeId)->where('leave_type_id', $leaveTypeId)->first();
                if ($leaveQuota) {
                    $leaveQuota->credit += $countArray[$key];
                } else {
                    $leaveQuota = new LeaveQuota(['employee_id' => $employeeId, 'leave_type_id' => $leaveTypeId, 'credit' => $countArray[$key]]);
                    $leaveQuota->load('leave');
                }
                $remarks = 'Monthly leave quota of '.$countArray[$key].' '.$leaveQuota->leave->name.' leave(s) credited.';
                if ($leaveQuota->save()) {
                    $leaveQuotaCount -= 1;
                    $leaveLogCount += 1;
                    $isSaved = $this->createLeaveLog($employeeId, $leaveTypeId, $leaveQuota, $countArray[$key], $remarks, true);
                    if ($isSaved) {
                        $leaveLogCount -= 1;
                    }
                }
            }
        }
        if ($leaveLogCount != 0 || $leaveQuotaCount != 0) {
            return ApiPayload::result('error', $leaveLogCount != 0 ? 'Error creating leave quota log(s).' : 'Error assigning leave(s).');
        }

        return ApiPayload::result('message', 'Leaves assigned successfully');
    }

    public function filterLogs(Request $request)
    {
        $employee = $request->employee;
        $start = $request->start_date ? Carbon::parse($request->start_date) : null;
        $end = $request->end_date ? Carbon::createFromFormat('Y-m-d H:i:s', $request->end_date.' 23:59:59') : null;
        $employees = Employee::where('status', 1)->where('is_hidden', 0)->get();
        if ($request->leave_type) {
            $leaveType = LeaveType::select('id', 'name')->where('status', 1)->where('id', $request->leave_type)->first();
            $leaveTypeId = $leaveType->id;
        } else {
            $leaveTypeId = 'All';
        }
        $leaveTypes = LeaveType::where('status', 1)->get();
        if (auth()->user()->hasPermissionTo('leave_quota.read')) {
            if ($employee !== null && $start !== null && $end !== null) {
                $leaveQuotaLogs = LeaveLog::where('employee_id', $employee)->where('created_at', '>=', $start)->where('created_at', '<=', $end)->orderBy('created_at', 'desc')->get();
            } elseif ($start !== null && $end !== null) {
                $leaveQuotaLogs = LeaveLog::where('created_at', '>=', $start)->where('created_at', '<=', $end)->orderBy('created_at', 'desc')->get();
            } elseif ($employee !== null && $start !== null) {
                $leaveQuotaLogs = LeaveLog::where('employee_id', $employee)->where('created_at', '>=', $start)->orderBy('created_at', 'desc')->get();
            } elseif ($employee !== null && $end !== null) {
                $leaveQuotaLogs = LeaveLog::where('employee_id', $employee)->where('created_at', '<=', $end)->orderBy('created_at', 'desc')->get();
            } elseif ($employee !== null) {
                $leaveQuotaLogs = LeaveLog::where('employee_id', $employee)->orderBy('created_at', 'desc')->get();
            } elseif ($start !== null) {
                $leaveQuotaLogs = LeaveLog::where('created_at', '>=', $start)->orderBy('created_at', 'desc')->get();
            } elseif ($end !== null) {
                $leaveQuotaLogs = LeaveLog::where('created_at', '<=', $end)->orderBy('created_at', 'desc')->get();
            } else {
                $leaveQuotaLogs = LeaveLog::orderBy('created_at', 'desc')->get();
            }
            if ($employee !== null) {
                $employeeId = Employee::where([['status', 1], ['id', $employee], ['is_hidden', 0]])->value('id');
            } else {
                $employeeId = null;
            }

            return compact('leaveQuotaLogs', 'leaveTypes', 'employees', 'leaveTypeId', 'start', 'end', 'employeeId');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }
}
