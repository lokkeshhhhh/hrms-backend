<?php

namespace App\Services\Leaves;

use App\Enums\Leaves\AllocationMethod;
use App\Enums\Leaves\LeaveLedgerType as Type;
use App\Models\Employee;
use App\Models\LeaveLog;
use App\Models\LeaveQuota;
use App\Models\LeaveYear;
use Illuminate\Support\Facades\DB;

final class LeaveQuotaService
{
    public function __construct(
        private readonly LeaveLedger $ledger,
        private readonly LeavePolicyService $policies,
        private readonly LeaveAccrualService $accrual,
    ) {}

    public function adjust(array $data, int $actor): LeaveQuota
    {
        return DB::transaction(function () use ($data, $actor) {
            $employee = Employee::lockForUpdate()->findOrFail($data['employee_id']);
            $year = LeaveYear::sharedLock()->findOrFail($data['leave_year_id']);
            $key = 'manual:'.$data['idempotency_key'];
            if ($entry = LeaveLog::where('idempotency_key', $key)->with('leaveQuota')->first()) {
                $quota = $entry->leaveQuota;
                abort_unless($quota->employee_id === $employee->id && $quota->leave_type_id === $data['leave_type_id']
                    && $quota->leave_year_id === $year->id && $entry->effective_on === $data['effective_on']
                    && LeaveLedger::units($entry->quantity) === LeaveLedger::units((string) $data['quantity'])
                    && $entry->remarks === $data['reason'], 409, 'The adjustment key was used for a different transaction.');

                return $quota;
            }

            $date = $data['effective_on'];
            abort_if($year->closed_at || $date < $year->starts_on || $date > $year->ends_on, 422, 'Choose a date in the open balance cycle.');
            $policy = $this->policies->resolve($employee, $date);
            abort_unless($policy && $this->policies->year($policy, $date)?->id === $year->id, 422, 'The cycle does not match the applicable policy.');
            $rule = $this->policies->rule($policy, $data['leave_type_id']);
            abort_unless($rule->requires_quota && $rule->leaveType->status, 422, 'An active quota-based rule is required.');

            $quota = $this->ledger->quota($employee->id, $rule->leave_type_id, $year);
            abort_if($quota->settled_at, 422, 'This balance was settled during offboarding.');
            $units = LeaveLedger::units((string) $data['quantity']);
            if ($units < 0) {
                $this->ledger->assertBalance($rule, $this->ledger->available($quota), -$units);
            }
            if ($units > 0 && $rule->max_accumulated_balance !== null) {
                abort_if($this->ledger->available($quota) + $units > LeaveLedger::units($rule->max_accumulated_balance),
                    422, 'The adjustment would exceed the accumulated balance limit.');
            }
            $this->ledger->post($quota, Type::Adjustment, $units, $key, $date, $actor, reason: $data['reason']);

            return $quota;
        }, 3);
    }

    public function allocate(array $employees, string $date, bool $preview, ?int $actor): array
    {
        return DB::transaction(function () use ($employees, $date, $preview, $actor) {
            $result = [];
            Employee::whereKey($employees)->orderBy('id')->get()->each(function (Employee $employee) use (&$result, $date, $preview, $actor) {
                array_push($result, ...$this->accrual->allocate($employee, $date, AllocationMethod::Manual, $preview, $actor));
            });

            return $result;
        }, 3);
    }
}
