<?php

namespace App\Services\Employee;

use App\Enums\Employee\EmployeeStatus;
use App\Models\Employee;
use App\Models\Headquarter;
use App\Models\User;
use App\Support\RoleAssignment;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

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
            $employee->update($data + ['mname' => null, 'sec_country_code' => null, 'sec_phone_number' => null, 'age' => null]);
            $employee->user?->update(['name' => $employee->fullName]);
        });
    }

    public function updateEmergencyDetails(Employee $employee, array $data): void
    {
        $employee->update($data);
    }

    public function updateAddressDetails(Employee $employee, array $data): void
    {
        $employee->update($data);
    }

    public function updateWorkDetails(Employee $employee, array $data): void
    {
        $employee->update($data + ['sub_manager_id' => null, 'people_manager' => null]);
    }

    public function updateAdditionalWorkDetails(Employee $employee, array $data, User $actor): void
    {
        DB::transaction(function () use ($employee, $data, $actor) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $role = Role::where('guard_name', 'web')->findOrFail($data['role_id']);
            RoleAssignment::assertAssignable($actor, $role);
            $primary = Headquarter::query()->lockForUpdate()->findOrFail($data['pri_headquarter_id']);
            $remote = (bool) ($data['is_wfh'] ?? false);
            if (! $remote && ($employee->is_wfh || $primary->id !== $employee->pri_hq_id)) {
                $occupied = $primary->priEmployee()->where('is_wfh', 0)->where('status', EmployeeStatus::Active->value)->count();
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
            $employee->update(Arr::only($data, ['joining_date', 'probation_period', 'role_id']) + $identity + [
                'is_probation' => $data['probation_period'] > 0,
                'appointment_date' => $this->setup->appointmentDate($data['joining_date'], (int) $data['probation_period']),
                'duration' => $data['duration'] ?? null,
                'is_hidden' => $data['is_hidden'] ?? false,
                'is_wfh' => $remote,
                'pri_hq_id' => $primary->id,
                'sec_hq_id' => $data['sec_headquarter_id'] ?? null,
            ]);

            if ($previousRoleId !== $role->id && $employee->user) {
                if ($previousRoleId) {
                    $employee->user->removeRole((int) $previousRoleId);
                }
                $employee->user->assignRole($role);
            }
        });
    }

    public function updateBankDetails(Employee $employee, array $data): void
    {
        $employee->update($data + array_fill_keys(['account_number', 'upi_id', 'ifsc_code', 'bank_name', 'branch_name', 'uan_number', 'esic_number'], null));
    }

    public function updateSalaryDetails(Employee $employee, array $data): void
    {
        $ctc = $data['ctc'] ?? null;
        $employee->update(['ctc' => $ctc, 'basic_salary' => $ctc ? $ctc / 12 : null]);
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
