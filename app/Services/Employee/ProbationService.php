<?php

namespace App\Services\Employee;

use App\Enums\Employee\DocumentStatus;
use App\Enums\Employee\EmployeeStatus;
use App\Enums\Permission;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class ProbationService
{
    public const DEFAULTS = [
        'employment_types' => [1, 2, 3, 4],
        'duration_days' => 0,
        'day_type' => 'calendar',
        'automatic_confirmation' => false,
        'manager_review_required' => false,
        'hr_approval_required' => false,
        'extensions_allowed' => true,
        'reminder_days' => [7, 1],
        'confirmation_document_type' => null,
    ];

    public function __construct(private readonly EmployeePolicySettings $settings) {}

    /**
     * Loads the approved policy for probation terms, reviews, extensions, and confirmation.
     */
    public function policy(): array
    {
        return $this->settings->get('probation', self::DEFAULTS);
    }

    /**
     * Resolves the employee's probation duration and computes the end date from the selected working or calendar-day rules.
     */
    public function terms(Employee $employee, array $data): array
    {
        $policy = $this->policy();
        $type = $employee->employment_type;
        $applicable = $type !== null && in_array($type->value, array_map(intval(...), $policy['employment_types']), true);
        $days = (int) ($data['probation_period_days'] ?? $employee->probation_period_days ?? ($applicable ? $policy['duration_days'] : 0));
        if ($days > 0 && (! $applicable || $employee->joining_date === null)) {
            throw ValidationException::withMessages(['probation_period_days' => 'Probation requires an applicable employment type and a joining date.']);
        }
        if ($days === 0) {
            return ['is_probation' => false, 'probation_period_days' => 0, 'probation_end_date' => null];
        }

        $date = CarbonImmutable::parse($employee->joining_date);
        if ($policy['day_type'] === 'working') {
            $limit = $date->addDays($days * 2 + 366);
            $holidays = Schema::hasTable('holidays')
                ? Holiday::query()->forEmployee()->nonDiscretionary()
                    ->whereBetween('date', [$date->toDateString(), $limit->toDateString()])->pluck('date')->flip()->all()
                : [];
            $elapsed = 0;
            while ($elapsed < $days) {
                $date = $date->addDay();
                if ($date > $limit) {
                    throw ValidationException::withMessages(['probation_period_days' => 'The working calendar cannot resolve a probation end date.']);
                }
                if ($date->isWeekday() && ! isset($holidays[$date->toDateString()])) {
                    $elapsed++;
                }
            }
        } else {
            $date = $date->addDays($days);
        }

        return ['is_probation' => true, 'probation_period_days' => $days, 'probation_end_date' => $date->toDateString()];
    }

    /**
     * Records the authorized manager or HR sign-off for the current probation end date.
     */
    public function review(Employee $employee, User $actor, string $kind, string $reason): void
    {
        DB::transaction(function () use ($employee, $actor, $kind, $reason) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            abort_unless($this->eligible($employee), 422, 'The employee is not in active probation.');
            abort_if($employee->user_id === $actor->id, 403);
            abort_unless($kind === 'manager' ? $employee->reporting_manager_id === $actor->id : $actor->can(Permission::EmployeeProbationReview->value), 403);
            $reviews = $employee->probation_review ?? [];
            $reviews[$kind] = ['actor_id' => $actor->id, 'end_date' => $employee->probation_end_date];
            $employee->forceFill(['probation_review' => $reviews])->save();

            activity('probation')->performedOn($employee)->causedBy($actor)->event('reviewed')
                ->withProperties(['review' => $kind, 'reason' => $reason])->log('Probation reviewed');
        });
    }

    /**
     * Moves the probation end date forward when permitted and resets reviews tied to the previous date.
     */
    public function extend(Employee $employee, User $actor, string $newEnd, string $reason): void
    {
        abort_unless($actor->can(Permission::EmployeeProbationReview->value), 403);
        DB::transaction(function () use ($employee, $actor, $newEnd, $reason) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $this->settings->lock('probation');
            $previous = $employee->probation_end_date;
            abort_unless($this->eligible($employee) && $this->policy()['extensions_allowed']
                && $newEnd > max($previous ?? $employee->joining_date, today()->toDateString()), 422,
                'Probation must be active and the new end date must be after the current end date and today.');
            $employee->forceFill(['probation_end_date' => $newEnd, 'probation_review' => (object) []])->save();
            activity('probation')->performedOn($employee)->causedBy($actor)->event('extended')
                ->withProperties(['previous' => $previous, 'end_date' => $newEnd, 'reason' => $reason])->log('Probation extended');
        });
    }

    /**
     * Moves a due employee to Active after the required reviews and confirmation document have been checked.
     */
    public function confirm(Employee $employee, ?User $actor): bool
    {
        abort_unless($actor === null || $actor->can(Permission::EmployeeProbationReview->value), 403);

        return DB::transaction(function () use ($employee, $actor) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $this->settings->lock('probation');
            if ($employee->status === EmployeeStatus::Active && $employee->confirmation_date !== null) {
                return true;
            }
            $policy = $this->policy();
            $reviews = $employee->probation_review ?? [];
            $end = $employee->probation_end_date;
            $documentType = $policy['confirmation_document_type'];
            $allowed = $this->eligible($employee) && $end !== null && $end <= today()->toDateString()
                && ($actor !== null || $policy['automatic_confirmation'])
                && (! $policy['manager_review_required'] || (($reviews['manager']['end_date'] ?? null) === $end
                    && ($reviews['manager']['actor_id'] ?? null) === $employee->reporting_manager_id))
                && (! $policy['hr_approval_required'] || ($reviews['hr']['end_date'] ?? null) === $end)
                && ($documentType === null || $employee->documentRequests()
                    ->whereHas('documentType', fn ($query) => $query->where('uuid', $documentType))
                    ->whereHas('latestSubmission', fn ($query) => $query->where('status', DocumentStatus::Verified->value))->exists());
            if (! $allowed) {
                abort_if($actor !== null, 422, 'The employee does not meet the probation confirmation requirements.');

                return false;
            }
            $employee->update(['status' => EmployeeStatus::Active, 'confirmation_date' => today()->toDateString()]);
            app(EmploymentSetupService::class)->initializeLeaveQuotas($employee);
            $audit = activity('probation')->performedOn($employee)->event('confirmed');
            if ($actor !== null) {
                $audit->causedBy($actor);
            }
            $audit->log('Probation confirmed');

            return true;
        });
    }

    /**
     * Checks that the employee is still in unconfirmed probation and has no recorded separation.
     */
    private function eligible(Employee $employee): bool
    {
        return $employee->status === EmployeeStatus::Probation && $employee->exit_type === null
            && $employee->confirmation_date === null;
    }
}
