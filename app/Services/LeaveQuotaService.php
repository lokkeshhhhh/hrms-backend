<?php

// * USE "./vendor/bin/pint app/Services/LeaveQuotaService.php" in the terminal for formatting. Always format before committing.

// ! NOT IN USE

/*
* Currently capable of being called when an employee is being created and default quota
* needs to be assigned, from the AssignMonthlyLeaves command, and for LeaveQuota module
* actions such as assigning monthly employee/intern leaves, or assigning custom leaves.
*/

namespace App\Services;

use App\Actions\CreateLeaveLog;
use App\Models\Employee;
use App\Models\LeaveQuota;
use App\Models\LeaveType;
use Illuminate\Database\Eloquent\Collection;

class LeaveQuotaService
{
    /**
     * Eloquent Collection or array of employee_ids as key and an associative array of leave_type_id & leave count per type as value.
     *
     * @var Collection|array
     */
    private $employeeData;

    /**
     *  Whether the leave quota is being credited or debited. *
     *
     * @var bool
     */
    private $isCredit;

    /**
     * Remarks to be used for LeaveLog records.
     *
     * @var ?string
     */
    private $remarks;

    /**
     * Holds collection of all active leave types.
     *
     * @var null|Collection
     */
    private static $activeLeaveTypes = null;

    /**
     * @var CreateLeaveLog
     */
    private $leaveLogCreator;

    /**
     * $employeeData, if an array, must be of the format [emp_id => [leave_type_id => count]].
     */
    public function __construct(
        Collection|array $employeeData,
        string $transactionType,
        ?string $remarks = null,
    ) {
        $this->employeeData = $employeeData;
        $this->isCredit = $transactionType == 'credit';
        $this->remarks = $remarks;

        // Only fetch active leave_types if not already fetched and if employeeData has not been passed.
        if (is_null(self::$activeLeaveTypes) && ($this->employeeData instanceof Collection)) {
            self::$activeLeaveTypes = $this->getActiveLeaveTypes();
        }

        $this->leaveLogCreator = new CreateLeaveLog;
    }

    /**
     * Create/Update LeaveQuota record(s) for employee(s) and a LeaveLog record for the action performed.
     */
    public function create(): void
    {

        if ($this->employeeData instanceof Collection) {
            // employee_data is a collection of Employee models.
            $employeeCount = count($this->employeeData);

            for ($i = 0; $i < $employeeCount; $i++) {
                $employee = $this->employeeData[$i];

                $this->createForEmployee($employee);
            }
        } elseif (is_array($this->employeeData)) {
            // employee_data contains array of employee_ids.
            foreach ($this->employeeData as $employeeId => $assocArr) {
                $employee = Employee::find($employeeId);
                if (! $employee) {
                    continue;
                }

                $this->createForEmployee($employee, $assocArr);
            }
        }
    }

    /**
     * Creates/updates leave_quota record for the given employee. If $leaveCountsPerType is provided, uses the associative
     * array's keys as leave_type_ids & values as count for the particular id. If $leaveCountsPerType is not provided,
     * gets the monthly quota for each LeaveType instance based on employee role. After update/create, in case the count of
     * leaves assigned is more than 0, a LeaveLog record is created.
     */
    private function createForEmployee(Employee $employee, ?array $leaveCountsPerType = null): void
    {
        if ($leaveCountsPerType) {
            foreach ($leaveCountsPerType as $leaveTypeId => $leaveCount) {
                $leaveQuota = $this->storeQuota($leaveTypeId, $employee->id, $leaveCount);

                if ($leaveCount > 0) {
                    $remarks = $this->remarks ?? ("Monthly quota of $leaveCount leaves ".($this->isCredit ? 'credited.' : 'debited.'));
                    $this->leaveLogCreator->execute(
                        $employee->id,
                        $leaveTypeId,
                        $leaveQuota,
                        $leaveCount,
                        $this->isCredit,
                        $remarks,
                    );
                }
            }
        } else {
            foreach (self::$activeLeaveTypes as $key => $leaveType) {

                $leaveCount = $this->getLeaveQuotaForEmployee($employee->role_id, $leaveType);
                if (! $leaveCount) {
                    continue;
                }

                $leaveQuota = $this->storeQuota($leaveType->id, $employee->id, $leaveCount);

                if ($leaveCount > 0) {
                    $remarks = "Monthly quota of $leaveCount leaves ".($this->isCredit ? 'credited.' : 'debited.');

                    $this->leaveLogCreator->execute(
                        $employee->id,
                        $leaveType->id,
                        $leaveQuota,
                        $leaveCount,
                        $this->isCredit,
                        $remarks,
                    );
                }
            }
        }
    }

    /**
     * Create or update an existing LeaveQuota record based on employee ID & type of leave.
     */
    private function storeQuota(int $leaveTypeId, int $employeeId, int|float $leaveCount): LeaveQuota
    {
        /** @var LeaveQuota */
        $leaveQuota = LeaveQuota::firstOrNew([
            'leave_type_id' => $leaveTypeId,
            'employee_id' => $employeeId,
        ]);

        if ($this->isCredit) {
            $leaveQuota->credit = $leaveQuota->credit + $leaveCount;
        } else {
            $leaveQuota->debit = $leaveQuota->debit + $leaveCount;
        }

        $leaveQuota->save();

        return $leaveQuota;
    }

    /**
     * Return leave_type quota based on employee's role (current table structure allows for employee & intern roles).
     */
    private function getLeaveQuotaForEmployee(?int $employeeRoleId, LeaveType $leaveType): int|float|null
    {
        /* TODO: Handle cases where a role_id might not be assigned to the employee or is not among the config
        files. Probably check for employee->user->role. In that case, take confirmation for cases where an employee
        have multiple roles (which role should take priority).
        */
        $leavesToBeCredited = null;

        if ($employeeRoleId == config('variable.employee_role_id')) {
            $leavesToBeCredited = $leaveType->employee_monthly_quota;
        } elseif ($employeeRoleId == config('variable.intern_role_id')) {
            $leavesToBeCredited = $leaveType->intern_monthly_quota;
        }

        return $leavesToBeCredited;
    }

    /**
     * Returns collection of all active leave types. Each item includes leave_type_id, status, and
     * quotas for different roles.
     */
    private function getActiveLeaveTypes(): Collection
    {
        /** @var Collection */
        $leaveTypes = LeaveType::where('status', true)
            ->select([
                'id',
                'status',
                'employee_monthly_quota',
                'intern_monthly_quota',
            ])
            ->get();

        return $leaveTypes;
    }
}
