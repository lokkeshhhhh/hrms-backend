<?php

namespace App\Services\Employee;

use App\Enums\Employee\EmployeeStatus;
use App\Enums\Employee\EmploymentType;
use App\Enums\Employee\ExitStatus;
use App\Enums\Permission;
use App\Mail\EmployeeAccountSetup;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Support\RoleAssignment;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class EmployeeAccountService
{
    public function __construct(private readonly OnboardingReadinessService $readiness) {}

    /**
     * Checks onboarding readiness, links a disabled user with the employment role, and queues a password setup invitation.
     */
    public function provision(Employee $employee, User $actor): User
    {
        abort_unless($actor->can(Permission::EmployeeAccountCreate->value) && $actor->can(Permission::EmployeeCreate->value), 403);

        return DB::transaction(function () use ($employee, $actor) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if ($employee->user !== null) {
                return $employee->user;
            }
            abort_if($employee->user_id !== null, 409, 'Restore the linked account before provisioning.');
            $this->readiness->enforce($employee, 'provision');

            $roleName = match ($employee->employment_type) {
                EmploymentType::STIPEND => 'intern',
                EmploymentType::CONTRACT_EMPLOYEE => 'contract',
                default => 'employee',
            };
            $role = Role::findByName($roleName, 'web');
            RoleAssignment::assertAssignable($actor, $role);
            try {
                DB::selectOne("SELECT set_config('hrms.provision_employee', ?, true)", [(string) $employee->id]);
                $user = User::create([
                    'name' => $employee->fullName, 'email' => $employee->work_email,
                    'password' => Str::random(64), 'status' => false,
                ]);
            } catch (UniqueConstraintViolationException $exception) {
                throw ValidationException::withMessages(['work_email' => 'The work email is already associated with an account.']);
            }
            DB::selectOne("SELECT set_config('hrms.provision_employee', '', true)");
            $user->assignRole($role);
            $employee->update(['user_id' => $user->id]);
            $this->issueSetup($employee);
            activity('employee-account')->performedOn($employee)->causedBy($actor)
                ->event('provisioned')->log('Employee account provisioned');

            return $user;
        });
    }

    /**
     * Reissues an unclaimed setup invitation after rechecking provisioning requirements.
     */
    public function resendSetup(Employee $employee, User $actor): void
    {
        abort_unless($actor->can(Permission::EmployeeAccountCreate->value), 403);
        DB::transaction(function () use ($employee, $actor) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            abort_unless($employee->user !== null && $employee->account_setup_token_hash !== null && $employee->exit_type === null,
                422, 'An unclaimed account setup invitation is required.');
            $this->readiness->enforce($employee, 'provision');
            $this->issueSetup($employee);
            activity('employee-account')->performedOn($employee)->causedBy($actor)
                ->event('setup_reissued')->log('Employee account setup invitation reissued');
        });
    }

    /**
     * Stores a hashed one-day setup token and queues the invitation to the employee's personal email.
     */
    private function issueSetup(Employee $employee): void
    {
        $token = Str::random(64);
        $employee->forceFill([
            'account_setup_token_hash' => hash('sha256', $token),
            'account_setup_expires_at' => now()->addDay(),
        ])->save();

        $invitation = (new EmployeeAccountSetup(route('auth.employee.setup'), $token))->afterCommit();
        Mail::to($employee->personal_email)->queue($invitation);
    }

    /**
     * Consumes the one-use invitation, saves the employee-selected password, and revokes any existing tokens.
     */
    public function acceptSetup(string $token, string $password): void
    {
        DB::transaction(function () use ($token, $password) {
            $employee = Employee::where('account_setup_token_hash', hash('sha256', $token))->lockForUpdate()->first();
            if ($employee === null || $employee->account_setup_expires_at === null || $employee->account_setup_expires_at->isPast()
                || $employee->user === null || $employee->exit_type !== null || ! in_array($employee->status, [
                    EmployeeStatus::Onboarding, EmployeeStatus::Active, EmployeeStatus::Probation,
                ], true)) {
                throw ValidationException::withMessages(['token' => 'The account invitation is invalid or expired.']);
            }
            $employee->user->update(['password' => $password]);
            $employee->user->tokens()->delete();
            $employee->forceFill(['account_setup_token_hash' => null, 'account_setup_expires_at' => null])->save();
            activity('employee-account')->performedOn($employee)->causedBy($employee->user)
                ->event('setup_completed')->log('Employee account setup completed');
        });
    }

    /**
     * Enables or suspends the linked user after checking the actor's authority and the employee's access eligibility.
     */
    public function setAccess(Employee $employee, User $actor, bool $enabled): void
    {
        abort_unless($actor->can(Permission::EmployeeAccountSuspensionUpdate->value) && $actor->can(Permission::EmployeeUpdate->value), 403);
        DB::transaction(function () use ($employee, $actor, $enabled) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            abort_unless($employee->user !== null, 422, 'Provision the account before changing access.');
            if (! $actor->can(Permission::UsersAssignAnyRole->value)) {
                foreach ($employee->user->roles as $role) {
                    RoleAssignment::assertAssignable($actor, $role);
                }
            }
            if ($enabled) {
                abort_if($employee->account_setup_token_hash !== null, 422, 'The employee must complete account setup before access can be enabled.');
                abort_unless($this->employeeEligibleForAccess($employee), 422, 'The employee is currently ineligible for account access.');
            }
            $this->setSuspension($employee, ! $enabled);
            activity('employee-account')->performedOn($employee)->causedBy($actor)
                ->event($enabled ? 'enabled' : 'suspended')->log('Employee account access updated');
        });
    }

    /**
     * Applies the configured pre-joining and notice-period rules and denies access after the last working date.
     */
    public function employeeEligibleForAccess(Employee $employee): bool
    {
        if ($employee->trashed() || ($employee->last_working_date !== null && $employee->last_working_date < today()->toDateString())) {
            return false;
        }
        if ($employee->exit_type !== null) {
            return in_array($employee->status, [EmployeeStatus::Resigned, EmployeeStatus::Terminated], true)
                && $this->readiness->policy()['access_during_notice'];
        }
        if ($employee->status === EmployeeStatus::Onboarding) {
            return $this->readiness->policy()['allow_pre_joining_access'];
        }

        return in_array($employee->status, [EmployeeStatus::Active, EmployeeStatus::Probation], true);
    }

    /**
     * Updates the linked user's access flag and revokes their API tokens on suspension.
     */
    public function setSuspension(Employee $employee, bool $suspended): void
    {
        $user = $employee->user;
        if ($user === null) {
            return;
        }
        $user->update(['status' => ! $suspended]);
        if ($suspended) {
            $user->tokens()->delete();
        }
    }

    /**
     * Rechecks the date and pending exit before disabling a linked account in the scheduled sweep.
     */
    public function suspendAfterDeboarding(Employee $employee): void
    {
        DB::transaction(function () use ($employee) {
            $employee = Employee::pastDeboardingDate()->lockForUpdate()->find($employee->id);
            if ($employee !== null && $employee->exit_status === ExitStatus::Pending && $employee->user?->status) {
                $this->setSuspension($employee, true);
            }
        });
    }
}
