<?php

namespace App\Services\Leaves;

use App\Enums\Leaves\LeaveLedgerType as Type;
use App\Events\LeaveCompensation;
use App\Models\Employee;
use App\Models\LeaveCycleRun;
use App\Models\LeaveQuota;
use App\Models\LeaveYear;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

final class LeaveSettlementService
{
    public function __construct(private readonly LeaveLedger $ledger, private readonly LeavePolicyService $policies) {}

    public function preview(LeaveYear $year, bool $encash = false)
    {
        return $year->quotas()->with(['employee', 'leaveType'])->orderBy('id')
            ->paginate(min(100, max(1, request()->integer('per_page', 25))))
            ->through(fn (LeaveQuota $quota) => ['quota' => $quota->uuid] + array_map(LeaveLedger::decimal(...), $this->amounts($year, $quota, $encash)));
    }

    public function execute(LeaveYear $year, bool $encash = false, ?int $actor = null): LeaveCycleRun
    {
        return DB::transaction(function () use ($year, $encash, $actor) {
            $year = LeaveYear::lockForUpdate()->findOrFail($year->id);
            if ($run = LeaveCycleRun::where('execution_key', 'close:'.$year->id)->first()) {
                return $run;
            }
            abort_if($year->ends_on >= today()->toDateString(), 422, 'The cycle must end before it can be closed.');
            abort_if($encash && $actor === null, 422, 'Encashment requires an authorized actor.');
            $nextStart = CarbonImmutable::parse($year->ends_on)->addDay();
            $next = LeaveYear::firstOrCreate([
                'calendar' => $year->calendar,
                'start_month' => $year->start_month, 'start_day' => $year->start_day,
                'starts_on' => $nextStart->toDateString(), 'ends_on' => $nextStart->addYear()->subDay()->toDateString(),
            ]);
            $next = LeaveYear::lockForUpdate()->findOrFail($next->id);
            abort_if($next->closed_at, 409, 'The destination cycle is already closed.');
            $run = LeaveCycleRun::create([
                'leave_year_id' => $year->id, 'actor_id' => $actor, 'kind' => 'settlement',
                'execution_key' => 'close:'.$year->id, 'effective_on' => today()->toDateString(),
            ]);
            $totals = ['carry_forward' => 0, 'encashment' => 0, 'expiry' => 0, 'deficit' => 0];
            $year->quotas()->whereNull('settled_at')->with(['employee', 'leaveType'])->reorder()->lockForUpdate()->eachById(function (LeaveQuota $quota) use ($year, $next, $run, $encash, $actor, &$totals) {
                $amounts = $this->amounts($year, $quota, $encash);
                foreach ($totals as $key => $total) {
                    $totals[$key] = $total + $amounts[$key];
                }
                $key = "close:{$year->id}:{$quota->id}";
                $carry = $amounts['carry_forward'];
                if ($carry !== 0) {
                    $recipient = $this->ledger->quota($quota->employee_id, $quota->leave_type_id, $next);
                    $this->ledger->post($recipient, Type::CarryForward, $carry, $key.':in', $next->starts_on, $actor, run: $run->id);
                    $this->ledger->post($quota, Type::SettlementTransfer, -$carry, $key.':out', $year->ends_on, $actor, run: $run->id);
                }
                $this->ledger->post($quota, Type::AnnualExpiry, $amounts['expiry'], $key.':expire', $year->ends_on, $actor, run: $run->id);
                $this->ledger->post($quota, Type::DeficitSettlement, $amounts['deficit'], $key.':deficit', $year->ends_on, $actor, run: $run->id);
                $entry = $this->ledger->post($quota, Type::Encashment, $amounts['encashment'], $key.':encash', $year->ends_on, $actor, run: $run->id);
                if ($entry) {
                    abort_unless(Event::hasListeners(LeaveCompensation::class), 503, 'An encashment consumer is required.');
                    LeaveCompensation::dispatch($entry->idempotency_key, $quota->employee_id, 'encashment', $entry->quantity, $year->ends_on);
                }
                $this->ledger->quota($quota->employee_id, $quota->leave_type_id, $next);
            });
            $run->update(['completed_at' => now(), 'result' => array_map(LeaveLedger::decimal(...), $totals)]);
            $year->update(['closed_at' => now()]);

            return $run;
        }, 3);
    }

    public function settleExit(Employee $employee, int $actor, array $items): void
    {
        DB::transaction(function () use ($employee, $actor, $items) {
            $employee = Employee::lockForUpdate()->findOrFail($employee->id);
            $date = $employee->last_working_date;
            abort_unless($date && $date <= today()->toDateString(), 422, 'The last working date must have passed or be today.');
            $encashments = collect($items)->filter(fn ($item) => isset($item['leave_quantity']));
            abort_if($encashments->count() !== $encashments->unique('source')->count(), 422, 'Include one encashment per leave balance.');
            $confirmed = $encashments->keyBy('source');
            $accounted = [];
            $years = LeaveYear::whereNull('closed_at')->whereHas('quotas',
                fn ($query) => $query->where('employee_id', $employee->id)->whereNull('settled_at'))
                ->orderBy('starts_on')->orderBy('id')->sharedLock()->get();
            foreach ($years as $year) {
                $quotas = $year->quotas()->where('employee_id', $employee->id)->whereNull('settled_at')->orderBy('id')->lockForUpdate()->get();
                $key = "exit:{$employee->id}:{$year->id}";
                $run = LeaveCycleRun::create([
                    'leave_year_id' => $year->id, 'actor_id' => $actor, 'kind' => 'exit_settlement',
                    'execution_key' => $key, 'effective_on' => $date,
                ]);
                $count = 0;
                foreach ($quotas as $quota) {
                    abort_if(LeaveLedger::units($quota->reserved) > 0, 409, 'Resolve reserved leave before approving final settlement.');
                    $available = $this->ledger->available($quota);
                    $payout = 0;
                    $item = $confirmed->get($quota->uuid);
                    if ($item) {
                        $policy = $this->policies->resolve($employee, min($date, $year->ends_on));
                        $rule = $policy?->rules()->where('leave_type_id', $quota->leave_type_id)->first();
                        $payout = LeaveLedger::units((string) $item['leave_quantity']);
                        abort_unless($rule?->allow_encashment && $date >= $year->starts_on && $item['kind'] === 'earning'
                            && $item['amount_minor'] > 0 && $payout > 0 && $payout <= $available
                            && ($rule->max_encashment === null || $payout <= LeaveLedger::units($rule->max_encashment)),
                            422, 'The leave encashment item exceeds the available or authorized entitlement.');
                        $accounted[] = $quota->uuid;
                    }
                    $source = $key.':'.$quota->id;
                    $this->ledger->post($quota, Type::Encashment, $payout, $source.':encash', $date, $actor, run: $run->id,
                        reason: 'Encashment included in the approved employee settlement.');
                    $this->ledger->post($quota, Type::AnnualExpiry, max(0, $available - $payout), $source.':expire', $date, $actor, run: $run->id);
                    $this->ledger->post($quota, Type::DeficitSettlement, max(0, -$available), $source.':deficit', $date, $actor, run: $run->id);
                    $quota->update(['settled_at' => now()]);
                    $count++;
                }
                $run->update(['completed_at' => now(), 'result' => ['settled_balances' => $count]]);
            }
            abort_unless(count($accounted) === $confirmed->count(), 422, 'Choose an open leave balance belonging to this employee.');
        }, 3);
    }

    private function amounts(LeaveYear $year, LeaveQuota $quota, bool $encash): array
    {
        $available = $this->ledger->available($quota);
        $policy = $this->policies->resolve($quota->employee, min($year->ends_on, $quota->employee->last_working_date ?? $year->ends_on));
        $rule = $policy?->rules()->where('leave_type_id', $quota->leave_type_id)->first();
        $eligible = $quota->employee->last_working_date === null || $quota->employee->last_working_date > $year->ends_on;
        $carry = 0;
        if ($eligible && $available > 0 && $rule?->allow_carry_forward) {
            $carry = intdiv($available * LeaveLedger::units($rule->carry_forward_percentage ?? 100), 10000);
            $carry = $rule->max_carry_forward === null ? $carry : min($carry, LeaveLedger::units($rule->max_carry_forward));
        } elseif ($eligible && $available < 0 && $rule?->carry_forward_negative) {
            $carry = $available;
        }
        $remaining = $available - $carry;
        $payout = $encash && $rule?->allow_encashment
            ? min(max(0, $remaining), $rule->max_encashment === null ? PHP_INT_MAX : LeaveLedger::units($rule->max_encashment))
            : 0;

        return ['carry_forward' => $carry, 'encashment' => $payout, 'expiry' => max(0, $remaining - $payout), 'deficit' => max(0, -$remaining)];
    }
}
