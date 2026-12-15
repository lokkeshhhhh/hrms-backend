<?php

namespace App\Services\Leaves;

use App\Enums\Leaves\LeaveLedgerType as Ledger;
use App\Enums\Leaves\LeaveStatus as Status;
use App\Models\Employee;
use App\Models\Leave;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class LeaveSandwichService
{
    public function __construct(
        private readonly LeaveCalendarService $calendar,
        private readonly LeavePolicyService $policies,
        private readonly LeaveLedger $ledger,
        private readonly LeaveAttendance $attendance,
    ) {}

    public function desired(Employee $employee, Collection $active): array
    {
        $days = $active->reject(fn (Leave $leave) => $leave->is_sandwich)
            ->sortBy([['date', 'asc'], ['duration', 'asc'], ['leave_type_id', 'asc']])->groupBy('date');
        $desired = [];
        $previous = null;
        foreach ($days as $date => $after) {
            if ($previous === null) {
                $previous = $after;

                continue;
            }
            $leftDay = $previous;
            $previous = $after;
            $left = $leftDay->first();
            $gapStart = CarbonImmutable::parse($left->date)->addDay();
            if ($gapStart->toDateString() >= $date) {
                continue;
            }

            foreach ($leftDay as $boundary) {
                $rule = $boundary->leavePolicyRule;
                if (! $rule->sandwich_enabled) {
                    continue;
                }
                $type = $rule->sandwich_across_types ? null : $boundary->leave_type_id;
                $before = $this->surrounding($days, $left->date, -1, $type);
                $right = $this->surrounding($days, $date, 1, $type);
                if (min($before->sum('quantity'), $right->sum('quantity')) < $rule->sandwich_min_surrounding) {
                    continue;
                }
                $gap = [];
                for ($day = $gapStart; $day->toDateString() < $date; $day = $day->addDay()) {
                    [$off, $holiday] = $this->calendar->day($employee, $day);
                    $public = $holiday && ! $holiday->is_discretionary;
                    if ($public ? ! $rule->sandwich_holidays : (! $off || ! $rule->sandwich_weekly_offs)) {
                        break;
                    }
                    [$policy, $assignment] = $this->policies->context($employee, $day->toDateString());
                    abort_unless($policy, 422, 'No policy applies to the intervening leave date.');
                    $appliedRule = $this->policies->rule($policy, $boundary->leave_type_id);
                    $gap[$day->toDateString()] = [
                        'policy' => $policy, 'assignment' => $assignment, 'rule' => $appliedRule,
                        'approved' => $before->every(fn ($leave) => $leave->statusValue() === Status::Approved)
                            && $right->every(fn ($leave) => $leave->statusValue() === Status::Approved),
                    ];
                }
                if (count($gap) === (int) $gapStart->diffInDays(CarbonImmutable::parse($date))) {
                    $desired += $gap;
                    break;
                }
            }
        }

        return $desired;
    }

    public function sync(Employee $employee, Collection $active, ?int $actor): void
    {
        $desired = $this->desired($employee, $active);
        foreach ($active->where('is_sandwich', true) as $leave) {
            $match = $desired[$leave->date] ?? null;
            if (! $match || $match['rule']->id !== $leave->leave_policy_rule_id
                || (! $match['approved'] && $leave->statusValue() === Status::Approved)) {
                $approved = $leave->statusValue() === Status::Approved;
                $this->ledger->leave($leave, $approved ? Ledger::Refund : Ledger::ReservationRelease, $actor);
                $leave->update(['status' => Status::Cancelled->value, 'decided_at' => now()]);
                if ($approved) {
                    $this->attendance->sync($employee, $leave->date);
                }

                continue;
            }
            if ($match['approved'] && $leave->statusValue() === Status::Pending) {
                $this->approve($leave, $employee, $actor);
            }
            unset($desired[$leave->date]);
        }
        foreach ($desired as $date => $entry) {
            $year = $this->policies->year($entry['policy'], $date, true);
            $leave = Leave::create([
                'employee_id' => $employee->id, 'leave_type_id' => $entry['rule']->leave_type_id,
                'leave_policy_rule_id' => $entry['rule']->id, 'leave_year_id' => $year->id,
                'leave_policy_assignment_id' => $entry['assignment']?->id, 'date' => $date,
                'duration' => 'single', 'quantity' => '1.00', 'is_sandwich' => true,
                'memo' => 'Intervening non-working day covered by the sandwich rule.',
            ])->refresh();
            $this->ledger->leave($leave, Ledger::Reservation, $actor);
            if ($entry['approved']) {
                $this->approve($leave, $employee, $actor);
            }
        }
    }

    private function surrounding(Collection $days, string $date, int $direction, ?int $type): Collection
    {
        $matching = collect();
        for ($day = CarbonImmutable::parse($date); $days->has($day->toDateString()); $day = $day->addDays($direction)) {
            $leaves = $days[$day->toDateString()];
            $leaves = $type === null ? $leaves : $leaves->where('leave_type_id', $type);
            if ($leaves->isEmpty()) {
                break;
            }
            $matching = $matching->concat($leaves);
        }

        return $matching;
    }

    private function approve(Leave $leave, Employee $employee, ?int $actor): void
    {
        $this->ledger->leave($leave, Ledger::Consumption, $actor);
        $leave->update(['status' => Status::Approved->value, 'decided_at' => now()]);
        $this->attendance->sync($employee, $leave->date);
    }
}
