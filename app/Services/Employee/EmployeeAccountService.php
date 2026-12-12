<?php

namespace App\Services\Employee;

use App\Enums\Employee\EmployeeStatus;
use App\Enums\Employee\ExitStatus;
use App\Enums\Permission;
use App\Mail\EmployeeCredentialsGenerated;
use App\Mail\WebmailAccountCreated;
use App\Models\Employee;
use App\Models\User;
use App\Support\RoleAssignment;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Throwable;

final class EmployeeAccountService
{
    public function __construct(
        private readonly EmploymentSetupService $setup,
        private readonly EmployeeEmailService $mailboxes,
    ) {}

    public function generateUniqueEmailAddress(string $dob, string $fname, string $lname): string
    {
        $fname = strtolower($fname);
        $lname = strtolower($lname);
        $dob = Carbon::parse($dob)->format('dm');
        $suffixes = array_unique(['', ...str_split($lname)]);
        foreach ($suffixes as $suffix) {
            $localPart = $fname.$suffix.$dob;
            if (! User::withTrashed()->where('email', $localPart.'@lancersglobal.co.in')->exists()
                && ! Employee::withTrashed()->where('email_address', $localPart.'@lancersglobal.co.in')->exists()) {
                return $localPart;
            }
        }

        return '';
    }

    public function createAccount(User $actor, Role $role, string $name, string $email, string $password): User
    {
        RoleAssignment::assertAssignable($actor, $role);
        try {
            $user = User::create(['name' => $name, 'email' => $email, 'password' => $password]);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['email_address' => 'User with the given email address already exists.']);
        }
        $user->assignRole($role);

        return $user;
    }

    public function createNewUser(Employee $employee, User $actor)
    {
        abort_unless($actor->can(Permission::EmployeeCreate->value), 403);

        return DB::transaction(function () use ($employee, $actor) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if ($employee->user_id) {
                return response()->json(['message' => 'A user record is already associated with this employee, please check.'], 400);
            }
            abort_if($employee->exit_type || in_array($employee->status, EmployeeStatus::archived(), true), 422, 'This employee is unavailable for account creation.');
            if (! $employee->employee_id || ! $employee->email_address || ! $employee->personal_email || ! $employee->role_id) {
                return response()->json(['message' => 'Complete the employee ID, role and email details before creating a user.'], 400);
            }

            $role = Role::where('guard_name', 'web')->findOrFail($employee->role_id);
            $password = generatePassword(16);
            $user = $this->createAccount($actor, $role, $employee->fullName, $employee->email_address, $password);
            $employee->update([
                'user_id' => $user->id,
                'status' => $employee->activeStatus(),
                'mailbox_pending' => true,
            ]);
            $this->setup->initialize($employee);

            DB::afterCommit(fn () => Mail::to($employee->personal_email)->queue(
                new EmployeeCredentialsGenerated($employee, $password, config('variable.hrms_login_url') ?: config('app.url'))
            ));

            return response()->json(['message' => 'Employee status successfully updated.']);
        });
    }

    public function toggleStatus(Employee $employee, User $actor)
    {
        return DB::transaction(function () use ($employee, $actor) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            abort_if($employee->exit_status !== ExitStatus::Pending, 422, 'This employee has already been deboarded.');
            abort_if(in_array($employee->status, EmployeeStatus::archived(), true), 422, 'Restore this employee before changing access.');
            $suspended = ! $employee->is_suspended && $employee->status !== EmployeeStatus::Onboarding;
            if (! $suspended && ! $employee->user_id) {
                return $this->createNewUser($employee, $actor);
            }
            $this->setSuspension($employee, $suspended);

            return response()->json(['message' => 'Suspension status updated successfully.']);
        });
    }

    public function suspendAfterDeboarding(Employee $employee): void
    {
        DB::transaction(function () use ($employee) {
            $employee = Employee::pastDeboardingDate()->lockForUpdate()->find($employee->id);
            if ($employee) {
                $this->setSuspension($employee, true);
            }
        });
    }

    public function setSuspension(Employee $employee, bool $suspended): void
    {
        $exitType = $employee->exit_type;
        if ($employee->exit_status === ExitStatus::Pending) {
            $employee->status = $exitType
                ? EmployeeStatus::exiting($exitType, suspended: $suspended)
                : ($suspended ? EmployeeStatus::Suspended : $employee->activeStatus());
        }
        $employee->save();
        $this->syncMailboxSuspension($employee, $suspended);
    }

    public function syncMailboxSuspension(Employee $employee, bool $suspended): void
    {
        if ($employee->email_address && ! app()->environment('local', 'testing')) {
            DB::afterCommit(function () use ($employee, $suspended) {
                try {
                    $suspended ? $this->mailboxes->suspend($employee->email_address) : $this->mailboxes->unsuspend($employee->email_address);
                } catch (Throwable $error) {
                    logger()->warning('Employee mailbox suspension update failed.', ['employee_id' => $employee->id]);
                }
            });
        }
    }

    public function createEmail(Employee $employee)
    {
        return DB::transaction(function () use ($employee) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if (! $employee->mailbox_pending) {
                return response()->json(['success' => false, 'message' => 'Employee already has an email account.'], 400);
            }
            if (! $employee->email_address || ! $employee->personal_email) {
                return response()->json(['success' => false, 'message' => 'Complete the employee email details before creating a mailbox.'], 422);
            }

            $password = generatePassword(16);
            if (! $this->provisionMailbox($employee, $password)) {
                return response()->json(['success' => false, 'message' => 'An error occurred while creating the email account, please contact administration.']);
            }
            DB::afterCommit(fn () => Mail::to($employee->personal_email)->queue(
                new WebmailAccountCreated($employee, $password, 'https://webmail.lancersglobal.co.in/')
            ));

            return response()->json(['success' => true, 'message' => 'Email account created successfully.']);
        });
    }

    public function provisionMailbox(Employee $employee, string $password): bool
    {
        try {
            if (! app()->environment('local', 'testing') && ! $this->mailboxes->create([
                'email_address' => $employee->email_address,
                'role_id' => $employee->role_id,
                'password' => $password,
            ])) {
                return false;
            }
        } catch (Throwable $error) {
            logger()->warning('Employee mailbox creation failed.', ['employee_id' => $employee->id]);

            return false;
        }
        $employee->update(['mailbox_pending' => false]);

        return true;
    }
}
