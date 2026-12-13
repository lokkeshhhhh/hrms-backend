<?php

namespace App\Services\Employee;

use App\Enums\Employee\EmployeeStatus;
use App\Models\Employee;
use App\Models\Headquarter;
use App\Models\Role;
use App\Models\User;
use App\Support\RoleAssignment;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EmployeeDetailsService
{
    public function __construct(
        private readonly EmploymentSetupService $setup,
        private readonly EmployeeIdService $ids,
    ) {}

    public function updatePersonalDetails(Employee $employee, array $data): void
    {
        DB::transaction(function () use ($employee, $data) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $employee->update($data + ['mname' => null, 'sec_country_code' => null, 'sec_phone_number' => null]);
            $employee->user?->update(['name' => $employee->fullName]);
        });
    }

    public function updateEmergencyDetails(Employee $employee, array $data): void
    {
        DB::transaction(fn () => Employee::query()->lockForUpdate()->findOrFail($employee->id)->update($data));
    }

    public function updateAddressDetails(Employee $employee, array $data): void
    {
        DB::transaction(fn () => Employee::query()->lockForUpdate()->findOrFail($employee->id)->update($data + ['address_line_two' => null, 'address_line_three' => null]));
    }

    public function updateWorkDetails(Employee $employee, array $data): void
    {
        DB::transaction(fn () => Employee::query()->lockForUpdate()->findOrFail($employee->id)->update($data + ['sub_manager_id' => null, 'people_manager' => null]));
    }

    public function updateAdditionalWorkDetails(Employee $employee, array $data, User $actor): void
    {
        DB::transaction(function () use ($employee, $data, $actor) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $role = Role::where('guard_name', 'web')->findOrFail($data['role_id']);
            RoleAssignment::assertAssignable($actor, $role);
            $primary = Headquarter::query()->lockForUpdate()->findOrFail($data['pri_headquarter_id']);
            $remote = (bool) ($data['is_wfh'] ?? false);
            if ($primary->capacity !== null && ! $remote && ($employee->is_wfh || $primary->id !== $employee->pri_hq_id)) {
                $occupied = $primary->primaryOnSiteEmployees()->count();
                if ($occupied >= $primary->capacity) {
                    throw ValidationException::withMessages(['headquarters' => 'Selected primary headquarter is already full.']);
                }
            }

            $identity = [];
            if ($employee->status === EmployeeStatus::Onboarding && ! $employee->email_address && ! $employee->employee_id) {
                $this->ids->lock();
                $this->ids->assertNext($employee, $data['employee_id'], $role->id);
                if (User::withTrashed()->where('email', $data['email_address'])->exists()
                    || Employee::where('email_address', $data['email_address'])->whereKeyNot($employee->id)->exists()) {
                    throw ValidationException::withMessages(['email_address' => 'The email address is already in use.']);
                }
                $identity = Arr::only($data, ['employee_id', 'email_address']);
            }

            $previousRoleId = $employee->role_id;
            $status = $employee->status;
            $appointment = $this->setup->appointmentDate($data['joining_date'], (int) $data['probation_period']);
            if ($status->exitType() === null) {
                if ($data['is_hidden'] ?? false) {
                    $status = EmployeeStatus::Hidden;
                } elseif (in_array($status, [EmployeeStatus::Active, EmployeeStatus::Probation], true)
                    || ($status === EmployeeStatus::Hidden && array_key_exists('is_hidden', $data))) {
                    $status = ! $employee->user_id && $status === EmployeeStatus::Hidden ? EmployeeStatus::Onboarding
                        : ($data['probation_period'] > 0 && $appointment > today()->toDateString() ? EmployeeStatus::Probation : EmployeeStatus::Active);
                }
            }
            $employee->update(Arr::only($data, ['joining_date', 'probation_period', 'role_id']) + $identity + [
                'is_probation' => $data['probation_period'] > 0,
                'appointment_date' => $appointment,
                'status' => $status,
                'is_wfh' => $remote,
                'pri_hq_id' => $primary->id,
                'sec_hq_id' => $data['sec_headquarter_id'] ?? null,
            ]);

            if ($previousRoleId !== $role->id && $employee->user) {
                $previousRole = $previousRoleId ? Role::withTrashed()->find($previousRoleId) : null;
                if ($previousRole) {
                    $employee->user->removeRole($previousRole);
                }
                $employee->user->assignRole($role);
            }
        });
    }

    public function updateBankDetails(Employee $employee, array $data): void
    {
        DB::transaction(fn () => Employee::query()->lockForUpdate()->findOrFail($employee->id)->update($data + array_fill_keys(['account_number', 'upi_id', 'ifsc_code', 'bank_name', 'branch_name'], null)));
    }

    public function updateSalaryDetails(Employee $employee, array $data): void
    {
        DB::transaction(fn () => Employee::query()->lockForUpdate()->findOrFail($employee->id)
            ->update(['ctc' => $data['ctc'] ?? null]));
    }

    public function convertToEmployee(int $id, User $actor): void
    {
        DB::transaction(function () use ($id, $actor) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($id);
            $role = Role::where('guard_name', 'web')->findOrFail(config('variable.employee_role_id'));
            RoleAssignment::assertAssignable($actor, $role);
            $employee->update(['role_id' => $role->id]);
            $employee->user?->assignRole($role);
        });
    }
}
