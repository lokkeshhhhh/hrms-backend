<?php

namespace App\Services\Leaves;

use App\Enums\Leaves\LeavePolicyState as State;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeavePolicy;
use App\Models\LeavePolicyAssignment;
use App\Models\LeavePolicyRule;
use App\Models\LeaveType;
use App\Models\LeaveYear;
use App\Support\ApiPayload;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class LeavePolicyService
{
    public function resolve(Employee $employee, string $date): ?LeavePolicy
    {
        return $this->context($employee, $date)[0];
    }

    public function context(Employee $employee, string $date): array
    {
        $assignment = $this->effective(LeavePolicyAssignment::where('employee_id', $employee->id), $date)
            ->with('leavePolicy')->first();
        $query = $this->released($date);
        $assignment ? $query->where('code', $assignment->leavePolicy->code) : $query->where('is_default', true);

        return [$query->latest('effective_from')->latest('version')->first(), $assignment];
    }

    public function released(string $date): Builder
    {
        return $this->effective(LeavePolicy::whereIn('state', [State::Published, State::Archived]), $date)
            ->where(fn (Builder $query) => $query->whereNull('archived_on')->orWhere('archived_on', '>', $date));
    }

    public function effective(Builder $query, string $date): Builder
    {
        return $query->where('effective_from', '<=', $date)
            ->where(fn (Builder $query) => $query->whereNull('effective_until')->orWhere('effective_until', '>=', $date));
    }

    public function rule(LeavePolicy $policy, int $type): LeavePolicyRule
    {
        return $policy->rules()->where('leave_type_id', $type)->with('leaveType')->first()
            ?? ApiPayload::invalid(['type' => 'The leave type is unavailable under the applicable policy.']);
    }

    public function version(?LeavePolicy $policy, array $data, bool $duplicate = false): LeavePolicy
    {
        return DB::transaction(function () use ($policy, $data, $duplicate) {
            DB::statement('LOCK TABLE leave_policies IN SHARE ROW EXCLUSIVE MODE');
            $policy = $policy ? LeavePolicy::lockForUpdate()->findOrFail($policy->id) : null;
            $code = $data['code'] ?? $policy->code;
            if ((! $policy || $duplicate) && LeavePolicy::where('code', $code)->exists()) {
                ApiPayload::invalid(['code' => 'This policy code already exists.']);
            }
            $fields = ['name', 'description', 'is_default', 'effective_from', 'effective_until', 'calendar', 'start_month', 'start_day'];
            $attributes = array_replace(
                ['calendar' => 'calendar', 'start_month' => 1, 'start_day' => 1],
                $policy?->only($fields) ?? [],
                $duplicate ? ['is_default' => false] : [],
                $data,
            );
            $this->validateDates($attributes);
            if ($policy?->state === State::Draft && ! $duplicate) {
                $policy->update($attributes);

                return $policy;
            }

            $attributes['code'] = $code;
            $attributes['version'] = (LeavePolicy::where('code', $code)->max('version') ?? 0) + 1;
            $copy = LeavePolicy::create($attributes);
            foreach ($policy?->rules ?? [] as $rule) {
                $copy->rules()->create($rule->replicate(['uuid', 'leave_policy_id'])->getAttributes());
            }

            return $copy->refresh();
        });
    }

    public function publish(LeavePolicy $policy): LeavePolicy
    {
        return DB::transaction(function () use ($policy) {
            DB::statement('LOCK TABLE leave_policies IN SHARE ROW EXCLUSIVE MODE');
            $policy = LeavePolicy::lockForUpdate()->findOrFail($policy->id);
            $this->draft($policy);
            $rules = $policy->rules()->with('leaveType')->get();
            abort_if($rules->isEmpty(), 422, 'A published policy must have at least one rule.');
            foreach ($rules as $rule) {
                $this->validateRule($rule, $policy);
            }

            $prior = LeavePolicy::where('code', $policy->code)->where('state', 'published')->latest('effective_from')->first();
            if ($prior) {
                abort_if($policy->effective_from <= $prior->effective_from, 422, 'A new release must begin after the previous release.');
                $this->assertCalendarTransition($prior, $policy, $policy->effective_from);
                abort_if(Leave::whereIn('leave_policy_rule_id', $prior->rules()->select('id'))
                    ->where('date', '>=', $policy->effective_from)->exists(), 409,
                    'Existing bookings must be resolved before publishing on this effective date.');
                $prior->update(['state' => State::Archived, 'archived_on' => $policy->effective_from]);
            }

            $policy->update(['state' => State::Published]);

            return $policy;
        });
    }

    public function archive(LeavePolicy $policy): LeavePolicy
    {
        return DB::transaction(function () use ($policy) {
            DB::statement('LOCK TABLE leave_policies IN SHARE ROW EXCLUSIVE MODE');
            $policy = LeavePolicy::lockForUpdate()->findOrFail($policy->id);
            abort_unless($policy->state === State::Published, 422, 'Only a published policy can be archived.');
            $date = today()->toDateString();
            abort_if(Leave::whereIn('leave_policy_rule_id', $policy->rules()->select('id'))
                ->where('date', '>=', $date)->whereIn('status', [1, 2])->exists(), 409,
                'Active bookings must be resolved before archiving this policy.');
            $policy->update(['state' => State::Archived, 'archived_on' => $date]);

            return $policy;
        });
    }

    public function draft(LeavePolicy $policy): void
    {
        abort_unless($policy->state === State::Draft, 409, 'Create a draft version to change a released policy.');
    }

    public function saveRule(LeavePolicy $policy, ?LeavePolicyRule $rule, array $data): LeavePolicyRule
    {
        return DB::transaction(function () use ($policy, $rule, $data) {
            $this->draft(LeavePolicy::lockForUpdate()->findOrFail($policy->id));
            $rule ??= $policy->rules()->make();
            $rule->fill($data);
            $this->validateRule($rule, $policy, false);
            $rule->save();

            return $rule->refresh();
        });
    }

    public function assign(Employee $employee, LeavePolicy $policy, array $dates, ?int $actor, ?LeavePolicyAssignment $existing = null): LeavePolicyAssignment
    {
        return DB::transaction(function () use ($employee, $policy, $dates, $actor, $existing) {
            Employee::lockForUpdate()->findOrFail($employee->id);
            $from = $dates['effective_from'];
            abort_unless($policy->state !== State::Draft && $this->released($from)->where('code', $policy->code)->exists(),
                422, 'The policy is unavailable on the assignment start date.');
            $previous = $this->resolve($employee, $from)
                ?? $this->resolve($employee, CarbonImmutable::parse($from)->subDay()->toDateString());
            if ($previous) {
                $this->assertCalendarTransition($previous, $policy, $from);
            }
            if ($existing) {
                $existing->refresh();
                abort_if($existing->effective_from < today()->toDateString()
                    && ($existing->effective_from !== $from || $existing->leave_policy_id !== $policy->id), 409, 'Preserve the historical portion of this assignment.');
                abort_if(Leave::where('leave_policy_assignment_id', $existing->id)->where(function (Builder $query) use ($from, $dates, $policy, $existing) {
                    if ($existing->leave_policy_id !== $policy->id) {
                        return;
                    }
                    $query->where('date', '<', $from);
                    if ($dates['effective_until'] ?? null) {
                        $query->orWhere('date', '>', $dates['effective_until']);
                    }
                })->exists() && ($existing->effective_from !== $from || $existing->effective_until !== ($dates['effective_until'] ?? null)
                    || $existing->leave_policy_id !== $policy->id), 409, 'The assignment is referenced by a leave application.');
            } else {
                abort_if(Leave::of($employee->id)->where('date', '>=', $from)
                    ->when($dates['effective_until'] ?? null, fn ($q, $until) => $q->where('date', '<=', $until))
                    ->whereIn('status', [1, 2])->exists(), 409, 'Active bookings already exist in the assignment window.');
            }

            $assignment = $existing ?? new LeavePolicyAssignment;
            $assignment->fill([
                'employee_id' => $employee->id, 'leave_policy_id' => $policy->id,
                'effective_from' => $from, 'effective_until' => $dates['effective_until'] ?? null,
                'assigned_by' => $actor,
            ])->save();

            return $assignment;
        });
    }

    public function year(LeavePolicy $policy, string $day, bool $create = false): ?LeaveYear
    {
        $date = CarbonImmutable::parse($day);
        $starts = $date->setDate($date->year, $policy->start_month, $policy->start_day);
        if ($starts->gt($date)) {
            $starts = $starts->subYear();
        }
        $attributes = [
            'calendar' => $policy->calendar, 'start_month' => $policy->start_month, 'start_day' => $policy->start_day,
            'starts_on' => $starts->toDateString(), 'ends_on' => $starts->addYear()->subDay()->toDateString(),
        ];

        return $create ? LeaveYear::firstOrCreate($attributes) : LeaveYear::where($attributes)->first();
    }

    private function validateDates(array $data): void
    {
        $calendar = $data['calendar'] instanceof \BackedEnum ? $data['calendar']->value : $data['calendar'];
        if (($data['effective_until'] ?? null) && $data['effective_until'] < $data['effective_from']) {
            ApiPayload::invalid(['effective_until' => 'The end must be on or after the start.']);
        }
        if (! checkdate($data['start_month'], $data['start_day'], 2001)
            || ($calendar === 'calendar' && ($data['start_month'] !== 1 || $data['start_day'] !== 1))) {
            ApiPayload::invalid(['start_day' => 'Use a valid annual cycle start. Calendar years start on January 1.']);
        }
    }

    private function assertCalendarTransition(LeavePolicy $previous, LeavePolicy $next, string $from): void
    {
        if ($previous->calendar === $next->calendar && $previous->start_month === $next->start_month && $previous->start_day === $next->start_day) {
            return;
        }

        $day = CarbonImmutable::parse($from);
        abort_unless($day->month === $previous->start_month && $day->day === $previous->start_day
            && $day->month === $next->start_month && $day->day === $next->start_day, 422,
            'Calendar changes require a shared cycle boundary or an entitlement transition.');
    }

    private function validateRule(LeavePolicyRule $rule, LeavePolicy $policy, bool $release = true): void
    {
        $quota = $rule->requires_quota ?? true;
        $mode = $rule->approval_mode ?? 'hr';
        $ruleType = LeaveType::findOrFail($rule->leave_type_id);
        $errors = [];
        $check = function (bool $invalid, string $field, string $message) use (&$errors) {
            if ($invalid) {
                $errors[$field] = $message;
            }
        };
        $check($release && ! $ruleType->status, 'leave_type_id', 'The leave type must be active.');
        $check(! $quota && ($rule->annual_quota > 0 || $rule->seniority || $rule->allow_negative_balance || $rule->allow_carry_forward || $rule->allow_encashment), 'requires_quota', 'These balance settings require quota.');
        $check($rule->allow_negative_balance && $rule->negative_balance_limit <= 0, 'negative_balance_limit', 'Set a positive negative balance limit.');
        $check($rule->carry_forward_negative && ! $rule->allow_negative_balance, 'carry_forward_negative', 'Negative carry-forward requires negative balance permission.');
        $check($rule->allow_approved_edit && $rule->allow_edit === false, 'allow_approved_edit', 'Enable application editing first.');
        $check($rule->cancellation_requires_approval && $rule->allow_cancel === false, 'cancellation_requires_approval', 'Enable cancellation first.');
        $check($rule->sandwich_enabled && ! ($rule->sandwich_weekly_offs || $rule->sandwich_holidays), 'sandwich_enabled', 'Select weekly offs or public holidays.');
        $check($mode === 'automatic' && ($rule->requires_sanction || $rule->timelogs_required || ! in_array($rule->approval_timing, [null, 'anytime'], true))
            && ! $rule->approval_levels, 'approval_mode', 'Configure a reviewer for sanction, timing or timelog checks.');
        $check($rule->min_approved_timelog_hours > 0 && ! $rule->timelogs_required, 'min_approved_timelog_hours', 'Enable timelog validation first.');
        $check($rule->extra_working_compensation !== null && $ruleType->code !== 'ewd', 'extra_working_compensation', 'Only extra working day rules can define this compensation.');
        $check(in_array($ruleType->code, ['lwp', 'ewd', 'unsanctioned'], true) && $quota, 'requires_quota', 'Unpaid, extra working day and unsanctioned leave must be quota-free.');
        $check($ruleType->code === 'discretionary' && ! $quota && $rule->max_annual_usage === null, 'max_annual_usage', 'Set an annual usage limit for quota-free discretionary leave.');
        $check($rule->rejection_leave_type_id && $rule->rejection_leave_type_id === $rule->leave_type_id, 'rejection_leave_type_id', 'Select a different leave type.');
        $check($release && $rule->rejection_leave_type_id && ! $policy->rules()->where('leave_type_id', $rule->rejection_leave_type_id)->exists(), 'rejection_leave_type_id', 'The replacement must have a rule in this policy.');
        $check($release && $rule->emergency_exceeded_action === 'convert_to_lwp' && ! $policy->rules()->whereRelation('leaveType', 'code', 'lwp')->exists(), 'emergency_exceeded_action', 'This policy needs a leave-without-pay rule.');
        $check(! empty($rule->eligibility['genders']) && count($rule->eligibility) === 1, 'eligibility', 'Include employee or employment criteria alongside gender eligibility.');
        if ($errors) {
            ApiPayload::invalid($errors);
        }
    }
}
