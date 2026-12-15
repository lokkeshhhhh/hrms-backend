<?php

namespace App\Services\Leaves;

use App\Enums\Leaves\AllocationFrequency;
use App\Enums\Leaves\AllocationMethod;
use App\Enums\Leaves\LeaveLedgerType as Type;
use App\Models\Employee;
use App\Models\LeaveCycleRun;
use App\Models\LeavePolicyRule;
use App\Models\LeaveQuota;
use App\Models\LeaveYear;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class LeaveAccrualService
{
    public function __construct(
        private readonly LeavePolicyService $policies,
        private readonly LeaveCalendarService $calendar,
        private readonly LeaveLedger $ledger,
    ) {}

    public function initialize(Employee $employee, string $date): void
    {
        $this->allocate($employee, $date);
        $this->allocate($employee, $date, AllocationMethod::EventBased, event: 'employment_start');
    }

    public function allocate(
        Employee $employee, string $through, AllocationMethod $method = AllocationMethod::Automatic,
        bool $preview = false, ?int $actor = null, ?string $event = null,
    ): array {
        return DB::transaction(function () use ($employee, $through, $method, $preview, $actor, $event) {
            $employee = Employee::query()->when(! $preview, fn ($query) => $query->lockForUpdate())->findOrFail($employee->id);
            $effective = min($through, $employee->last_working_date ?? $through);
            $policy = $this->policies->resolve($employee, $effective);
            if (! $employee->joining_date || $through < $employee->joining_date || ! $policy) {
                return [];
            }
            $year = $this->policies->year($policy, $effective, ! $preview);
            if (! $year) {
                $start = CarbonImmutable::parse($effective)->setDate((int) substr($effective, 0, 4), $policy->start_month, $policy->start_day);
                $start = $start->toDateString() > $effective ? $start->subYear() : $start;
                $year = new LeaveYear(['starts_on' => $start->toDateString(), 'ends_on' => $start->addYear()->subDay()->toDateString()]);
            } elseif (! $preview) {
                $year = LeaveYear::sharedLock()->findOrFail($year->id);
            }
            if ($year->closed_at || ($method === AllocationMethod::EventBased
                && ($event !== 'employment_start' || $employee->joining_date < $year->starts_on || $employee->joining_date > $year->ends_on))) {
                return [];
            }
            $start = CarbonImmutable::parse($year->starts_on);
            $end = CarbonImmutable::parse($year->ends_on);
            $asOf = CarbonImmutable::parse($through);
            $rulesByDate = [];
            $result = [];
            $previewQuotas = [];
            // Each month is a non-overlapping slice. Releasing a new frequency cannot grant the same month twice.
            for ($month = 0; $month < 12; $month++) {
                $slice = $start->addMonthsNoOverflow($month);
                $sliceEnd = $month === 11 ? $end : $start->addMonthsNoOverflow($month + 1)->subDay();
                $ruleDate = max($slice->toDateString(), $employee->joining_date);
                $activePolicy = $this->policies->resolve($employee, $ruleDate);
                if (! $activePolicy || $activePolicy->calendar !== $policy->calendar
                    || $activePolicy->start_month !== $policy->start_month || $activePolicy->start_day !== $policy->start_day) {
                    continue;
                }
                $rules = $rulesByDate[$activePolicy->id] ??= $activePolicy->rules()->where('requires_quota', true)
                    ->whereRelation('leaveType', 'status', true)->orderBy('leave_type_id')->get();
                foreach ($rules as $rule) {
                    $quota = $preview
                        ? ($previewQuotas[$rule->leave_type_id] ??= LeaveQuota::where([
                            'employee_id' => $employee->id, 'leave_type_id' => $rule->leave_type_id, 'leave_year_id' => $year->id,
                        ])->first() ?? new LeaveQuota)
                        : $this->ledger->quota($employee->id, $rule->leave_type_id, $year);
                    if ($quota->settled_at || $rule->allocation_method !== $method->value) {
                        continue;
                    }
                    $months = match (AllocationFrequency::from($rule->allocation_frequency)) {
                        AllocationFrequency::Monthly => 1,
                        AllocationFrequency::Quarterly => 3,
                        AllocationFrequency::HalfYearly => 6,
                        AllocationFrequency::Annually => 12,
                    };
                    $periodStart = $start->addMonthsNoOverflow(intdiv($month, $months) * $months);
                    $periodEnd = $start->addMonthsNoOverflow((intdiv($month, $months) + 1) * $months)->subDay();
                    if ($employee->joining_date > $periodEnd->toDateString()
                        || ($employee->last_working_date && $periodStart->toDateString() > $employee->last_working_date
                            && ! $quota?->transactions()->where('idempotency_key', 'like', "accrual:{$employee->id}:{$rule->leave_type_id}:{$year->id}:{$month}:%")->exists())) {
                        continue;
                    }
                    $scheduled = $periodStart->setDay(min($rule->allocation_day, $periodStart->daysInMonth));
                    if ($scheduled->lt($periodStart)) {
                        $scheduled = $periodStart;
                    }
                    if ($scheduled->gt($asOf) || ($method === AllocationMethod::EventBased && ! $event)) {
                        continue;
                    }
                    $target = $employee->last_working_date && $periodStart->toDateString() > $employee->last_working_date
                        ? 0 : $this->target($employee, $rule, $slice, $sliceEnd, $month, $months);
                    $entry = $this->postSlice($employee, $rule, $year, $quota, $month, $target, $through, $preview, $actor, $event);
                    if ($entry) {
                        $result[] = $entry;
                        if ($preview) {
                            $quota->accrued = LeaveLedger::decimal(LeaveLedger::units($quota->accrued) + LeaveLedger::units($entry['quantity']));
                        }
                    }
                }
            }

            return array_values(array_filter($result));
        }, 3);
    }

    private function target(Employee $employee, LeavePolicyRule $rule, CarbonImmutable $start, CarbonImmutable $end, int $month, int $period): int
    {
        $join = CarbonImmutable::parse($employee->joining_date);
        $exit = $employee->last_working_date ? CarbonImmutable::parse($employee->last_working_date) : null;
        if ($exit && $exit->lt($start) && ($rule->prorate_exit || $period < 12)) {
            return 0;
        }

        $service = (int) $join->diffInDays($start, false);
        $annual = LeaveLedger::units($rule->annual_quota);
        $tierAt = -1;
        foreach ($rule->seniority ?? [] as $tier) {
            if ($service >= $tier['service_days'] && $tier['service_days'] > $tierAt) {
                $annual = LeaveLedger::units((string) $tier['annual_quota']);
                $tierAt = $tier['service_days'];
            }
        }
        $share = intdiv($annual * ($month + 1), 12) - intdiv($annual * $month, 12);
        $eligible = 0;
        $days = (int) $start->diffInDays($end) + 1;
        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            $date = $day->toDateString();
            if (($rule->prorate_joining && $day->lt($join)) || ($rule->prorate_exit && $exit && $day->gt($exit))
                || (! $rule->accrue_during_probation && $this->calendar->probation($employee, $date))
                || (! $rule->accrue_during_notice && $this->calendar->notice($employee, $date))) {
                continue;
            }
            $eligible++;
        }

        return intdiv($share * $eligible, $days);
    }

    private function postSlice(
        Employee $employee, LeavePolicyRule $rule, LeaveYear $year, ?LeaveQuota $quota, int $month, int $target,
        string $date, bool $preview, ?int $actor, ?string $event,
    ): ?array {
        $prefix = "accrual:{$employee->id}:{$rule->leave_type_id}:{$year->id}:{$month}:";
        $previous = $quota?->exists ? $quota->transactions()->where('idempotency_key', 'like', $prefix.'%') : null;
        $granted = LeaveLedger::units($previous?->sum('quantity'));
        $attempts = LeaveCycleRun::where('execution_key', 'like', $prefix.'%');
        $last = $year->id ? $attempts->latest('id')->first() : null;
        if (($last && ($last->result['target'] ?? null) === $target) || (! $last && $target === 0)) {
            return null;
        }
        $units = $last && $target > ($last->result['target'] ?? 0)
            ? $target - $last->result['target'] : $target - $granted;
        if ($units > 0 && $rule->max_accumulated_balance !== null) {
            $units = min($units, max(0, LeaveLedger::units($rule->max_accumulated_balance) - ($quota ? $this->ledger->available($quota) : 0)));
        }
        $key = $prefix.($last?->id ?? 0).':'.$target;
        if (! $preview) {
            $run = LeaveCycleRun::create([
                'leave_year_id' => $year->id, 'actor_id' => $actor,
                'kind' => $units < 0 ? 'proration' : ($event ? 'initialization' : 'allocation'),
                'execution_key' => $key, 'effective_on' => $date,
                'result' => ['month' => $month + 1, 'quantity' => LeaveLedger::decimal($units), 'event' => $event, 'target' => $target],
                'completed_at' => now(),
            ]);
            $this->ledger->post($quota, $units < 0 ? Type::Proration : Type::Allocation, $units, $key, $date, $actor, run: $run->id);
        }

        return $units === 0 ? null : ['employee' => $employee->uuid, 'leave_type_id' => $rule->leave_type_id, 'month' => $month + 1, 'quantity' => LeaveLedger::decimal($units)];
    }
}
