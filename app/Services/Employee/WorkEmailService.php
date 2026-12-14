<?php

namespace App\Services\Employee;

use App\Enums\Permission;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class WorkEmailService
{
    public function __construct(
        private readonly OnboardingReadinessService $readiness,
        private readonly EmployeePolicySettings $settings,
    ) {}

    /**
     * Validates and reserves the work address, updates the linked login if present, and revokes its tokens after a change.
     */
    public function assign(Employee $employee, User $actor, string $email, ?string $reason = null): void
    {
        abort_unless($actor->can(Permission::EmployeeWorkEmailUpdate->value), 403);
        $email = strtolower(trim($email));
        DB::transaction(function () use ($employee, $actor, $email, $reason) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            abort_if($employee->exit_type !== null, 422, 'The employee has a recorded separation.');
            $this->settings->lock('onboarding');

            $domains = array_map(strtolower(...), $this->readiness->policy()['work_email_domains']);
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 191
                || ($domains !== [] && ! in_array(substr(strrchr($email, '@'), 1), $domains, true))) {
                throw ValidationException::withMessages(['work_email' => 'Enter a valid work email in an allowed organization domain.']);
            }

            $previous = $employee->work_email;
            if ($previous === $email && ($employee->user === null || $employee->user->email === $email)) {
                return;
            }
            if ($previous !== null && ! filled(trim((string) $reason))) {
                throw ValidationException::withMessages(['reason' => 'Provide a reason for changing the work email.']);
            }
            if (Employee::withTrashed()->whereRaw('lower(work_email) = ?', [$email])->whereKeyNot($employee->id)->exists()
                || User::withTrashed()->whereRaw('lower(email) = ?', [$email])->when($employee->user_id, fn ($query, $id) => $query->whereKeyNot($id))->exists()) {
                throw ValidationException::withMessages(['work_email' => 'This email is already in use.']);
            }

            $employee->update(['work_email' => $email, 'mailbox_pending' => true]);
            if ($employee->user !== null) {
                $employee->user->forceFill(['email' => $email, 'email_verified_at' => null])->save();
                $employee->user->tokens()->delete();
            }

            activity('employee-identity')->performedOn($employee)->causedBy($actor)
                ->event('work_email_assigned')->withProperties(['previous' => $previous, 'email' => $email, 'reason' => $reason])
                ->log('Employee work email assigned');
        });
    }
}
