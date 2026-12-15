<?php

namespace App\Services\Leaves;

use App\Enums\Employee\EmployeeStatus;
use App\Enums\Leaves\LeaveDuration;
use App\Enums\Leaves\PolicyLeaveType;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeavePolicyRule as Rule;
use App\Models\LeaveType;
use App\Models\User;
use App\Support\ApiPayload;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class LeaveApplicationRules
{
    public function __construct(private readonly LeavePolicyService $policies, private readonly LeaveCalendarService $calendar) {}

    public function plan(Employee $employee, User $actor, LeaveType $type, array $dates, LeaveDuration $duration, array $data, Collection $active): array
    {
        abort_unless($type->status, 422, 'The selected leave type is inactive.');
        $entries = $excluded = [];
        foreach ($dates as $date) {
            $day = CarbonImmutable::parse($date);
            [$policy, $assignment] = $this->policies->context($employee, $date);
            abort_unless($policy, 422, "No applicable leave policy for {$date}.");
            $rule = $this->policies->rule($policy, $type->id);
            [$weeklyOff, $holiday] = $this->calendar->day($employee, $day);
            $nonWorking = $weeklyOff || ($holiday && ! $holiday->is_discretionary);
            if (($rule->working_day_restriction === 'working_days' && $nonWorking)
                || ($rule->working_day_restriction === 'non_working_days' && ! $nonWorking)) {
                $excluded[] = ['date' => $date, 'reason' => $weeklyOff ? 'weekly_off' : ($nonWorking ? 'public_holiday' : 'working_day')];

                continue;
            }
            abort_if(filled($data['override_reason'] ?? null)
                && (! $rule->allow_override || ! $actor->can('leave.override')), 403, 'Policy override is not authorized.');
            $emergency = $this->validateDay($employee, $actor, $rule, $day, $duration, $data, $holiday?->is_discretionary ?? false);
            if ($active->contains(fn (Leave $leave) => $leave->date === $date && ! $leave->is_sandwich
                && $duration->overlaps(LeaveDuration::from($leave->duration)))) {
                ApiPayload::invalid(['date' => "An active leave overlaps {$date}."]);
            }
            $entries[] = compact('date', 'policy', 'assignment', 'rule', 'emergency', 'duration');
        }

        abort_if($entries === [], 422, 'The submission has no eligible dates.');
        $entries = $this->emergency($entries, $active, $actor, $employee, $data);
        $this->usage($entries, $active, $data);

        return [$entries, $excluded];
    }

    private function validateDay(Employee $employee, User $actor, Rule $rule, CarbonImmutable $day, LeaveDuration $duration, array $data, bool $discretionaryHoliday): bool
    {
        $date = $day->toDateString();
        $daysAhead = (int) CarbonImmutable::today()->diffInDays($day, false);
        $joined = $employee->joining_date && $employee->joining_date <= $date;
        abort_unless($joined && (! $employee->last_working_date || $date <= $employee->last_working_date)
            && ! in_array($employee->status, [EmployeeStatus::Onboarding, EmployeeStatus::Inactive, EmployeeStatus::Suspended, EmployeeStatus::Hidden], true),
            422, 'The employee is ineligible on the requested date.');
        $eligibility = $rule->eligibility ?? [];
        abort_if((isset($eligibility['genders']) && ! in_array($employee->gender, $eligibility['genders'], true))
            || (isset($eligibility['employment_types']) && ! in_array($employee->employment_type?->value, array_map('intval', $eligibility['employment_types']), true))
            || (isset($eligibility['employee_uuids']) && ! in_array($employee->uuid, $eligibility['employee_uuids'], true)),
            422, 'The employee does not meet the leave type eligibility criteria.');
        abort_if($rule->admin_only && ! $actor->can('leave_type.admin_only'), 403, 'This leave type requires administrative permission.');
        abort_if(($rule->restrict_permanent_wfh && $employee->is_wfh)
            || (! $rule->allow_during_probation && $this->calendar->probation($employee, $date))
            || (! $rule->allow_during_notice && $this->calendar->notice($employee, $date))
            || CarbonImmutable::parse($employee->joining_date)->diffInDays($day) < $rule->min_service_days, 422, 'The employee does not meet the leave eligibility requirements.');
        abort_if($duration !== LeaveDuration::Single && ! $rule->allow_half_day, 422, 'Half days are disabled for this type.');
        abort_if($rule->reason_required && blank($data['memo'] ?? null), 422, 'A reason is required.');
        abort_if($rule->max_advance_days !== null && $daysAhead > $rule->max_advance_days, 422, 'The date exceeds the advance booking limit.');
        abort_if($daysAhead < 0 && (! $rule->allow_backdated || ($rule->max_backdated_days !== null && -$daysAhead > $rule->max_backdated_days)),
            422, 'The selected date exceeds the backdating policy.');
        foreach ($rule->blackouts ?? [] as $range) {
            abort_if($date >= $range['from'] && $date <= $range['until'], 422, 'The date is in a blackout period.');
        }
        if ($rule->restrict_discretionary_holidays) {
            $birthday = $employee->dob ? CarbonImmutable::parse($employee->dob) : null;
            abort_unless($discretionaryHoliday || ($rule->allow_birthday && $birthday?->format('m-d') === $day->format('m-d'))
                || ($rule->allow_custom_discretionary && $actor->can('leave.override') && filled($data['override_reason'] ?? null)),
                422, 'Choose an eligible discretionary holiday or birthday.');
        }
        $emergency = $daysAhead >= 0 && $daysAhead < $rule->min_advance_notice;
        abort_if($emergency && ! $rule->allow_emergency, 422, 'This application does not meet the advance notice requirement.');

        return $emergency;
    }

    private function emergency(array $entries, Collection $active, User $actor, Employee $employee, array $data): array
    {
        $groups = collect($entries)->filter(fn ($entry) => $entry['emergency'])
            ->groupBy(fn ($entry) => $entry['rule']->leave_type_id.':'.substr($entry['date'], 0, 7), preserveKeys: true);
        foreach ($groups as $group) {
            $month = substr($group->first()['date'], 0, 7);
            $prior = $active->filter(fn (Leave $leave) => $leave->is_emergency && str_starts_with($leave->date, $month));
            $units = $group->sum(fn ($entry) => $entry['duration']->units());
            foreach ($group as $index => $entry) {
                $rule = $entry['rule'];
                $events = $prior->where('leave_type_id', $rule->leave_type_id);
                $count = $rule->emergency_counting === 'records'
                    ? ($events->count() + $group->count()) * 100
                    : $events->sum(fn ($leave) => LeaveLedger::units($leave->quantity)) + $units;
                $totalDuration = collect($entries)->where('emergency', true)->sum(fn ($item) => $item['duration']->units());
                abort_if($rule->max_emergency_duration !== null && $totalDuration > LeaveLedger::units($rule->max_emergency_duration),
                    422, 'The emergency leave duration exceeds the policy.');
                abort_if($rule->emergency_attachment_required && empty($data['has_attachment']), 422, 'Emergency leave requires documentation.');
                if ($rule->max_monthly_emergency === null || $count <= LeaveLedger::units($rule->max_monthly_emergency)) {
                    continue;
                }
                if ($rule->emergency_exceeded_action === 'override' && $rule->allow_override && $actor->can('leave.override')
                    && filled($data['override_reason'] ?? null)) {
                    continue;
                }
                abort_unless($rule->emergency_exceeded_action === 'convert_to_lwp', 422, 'The monthly emergency allowance has been exceeded.');
                $type = LeaveType::where('code', PolicyLeaveType::LeaveWithoutPay->value)->where('status', true)->firstOrFail();
                $replacement = $this->policies->rule($entry['policy'], $type->id);
                [$weeklyOff,$holiday] = $this->calendar->day($employee, CarbonImmutable::parse($entry['date']));
                $nonWorking = $weeklyOff || ($holiday && ! $holiday->is_discretionary);
                abort_if(($replacement->working_day_restriction === 'working_days' && $nonWorking)
                    || ($replacement->working_day_restriction === 'non_working_days' && ! $nonWorking), 422, 'The replacement leave type is unavailable on this date.');
                $this->validateDay($employee, $actor, $replacement, CarbonImmutable::parse($entry['date']),
                    $entry['duration'], $data, $holiday?->is_discretionary ?? false);
                $entries[$index]['rule'] = $replacement;
                $entries[$index]['converted'] = true;
            }
        }

        return $entries;
    }

    public function usage(array $entries, Collection $active, array $data): void
    {
        $byType = collect($entries)->groupBy(fn ($entry) => $entry['rule']->leave_type_id);
        foreach ($entries as $entry) {
            ['rule' => $rule,'policy' => $policy,'date' => $date] = $entry;
            $typeEntries = $byType[$rule->leave_type_id];
            $current = $active->where('leave_type_id', $rule->leave_type_id);
            $units = $typeEntries->sum(fn ($row) => $row['duration']->units());
            abort_if($units < LeaveLedger::units($rule->min_duration), 422, 'The submitted leave is shorter than the minimum duration.');
            abort_if(($rule->attachment_required || ($rule->attachment_after_duration !== null
                && $units > LeaveLedger::units($rule->attachment_after_duration))) && empty($data['has_attachment']),
                422, 'This leave requires an attachment.');

            $month = substr($date, 0, 7);
            $thisMonth = $typeEntries->filter(fn ($row) => str_starts_with($row['date'], $month));
            $previousMonth = $current->filter(fn ($leave) => str_starts_with($leave->date, $month));
            $monthlyUnits = $previousMonth->sum(fn ($leave) => LeaveLedger::units($leave->quantity)) + $thisMonth->sum(fn ($row) => $row['duration']->units());
            abort_if($rule->max_monthly_usage !== null && $monthlyUnits > LeaveLedger::units($rule->max_monthly_usage), 422, 'The monthly usage limit is exceeded.');
            if ($rule->max_monthly_applications !== null) {
                $applications = $previousMonth->reject(fn ($leave) => $leave->is_sandwich)
                    ->keyBy(fn ($leave) => $leave->submission_uuid ?? $leave->uuid);
                $additional = $applications->has($data['submission_uuid'] ?? '') ? 0 : 1;
                abort_if($applications->count() + $additional > $rule->max_monthly_applications, 422, 'The monthly application limit is exceeded.');
            }

            $day = CarbonImmutable::parse($date);
            $start = $day->setDate($day->year, $policy->start_month, $policy->start_day);
            $start = $start->gt($day) ? $start->subYear() : $start;
            $from = $start->toDateString();
            $until = $start->addYear()->toDateString();
            $inYear = fn ($value) => $value >= $from && $value < $until;
            $annualUnits = $current->filter(fn ($leave) => $inYear($leave->date))->sum(fn ($leave) => LeaveLedger::units($leave->quantity))
                + $typeEntries->filter(fn ($row) => $inYear($row['date']))->sum(fn ($row) => $row['duration']->units());
            abort_if($rule->max_annual_usage !== null && $annualUnits > LeaveLedger::units($rule->max_annual_usage), 422, 'The annual usage limit is exceeded.');

            if ($rule->max_consecutive_duration !== null) {
                $byDay = $current->map(fn ($leave) => ['date' => $leave->date, 'units' => LeaveLedger::units($leave->quantity)])
                    ->concat($typeEntries->map(fn ($row) => ['date' => $row['date'], 'units' => $row['duration']->units()]))
                    ->groupBy('date')->map(fn ($rows) => $rows->sum('units'));
                $consecutive = $byDay[$date];
                foreach ([-1, 1] as $direction) {
                    $cursor = $day->addDays($direction);
                    while (isset($byDay[$cursor->toDateString()])) {
                        $consecutive += $byDay[$cursor->toDateString()];
                        $cursor = $cursor->addDays($direction);
                    }
                }
                abort_if($consecutive > LeaveLedger::units($rule->max_consecutive_duration), 422, 'The consecutive leave limit is exceeded.');
            }
        }
    }
}
