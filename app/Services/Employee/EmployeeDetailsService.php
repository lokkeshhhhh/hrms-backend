<?php

namespace App\Services\Employee;

use App\Enums\Employee\EmployeeStatus;
use App\Enums\Employee\EmploymentType;
use App\Models\Employee;
use App\Models\Headquarter;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class EmployeeDetailsService
{
    public function __construct(
        private readonly ProbationService $probation,
    ) {}

    /**
     * Saves the employee's personal and contact details and keeps their linked user name and invitation state in sync.
     */
    public function updatePersonalDetails(Employee $employee, array $data): void
    {
        DB::transaction(function () use ($employee, $data) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $previousEmail = $employee->personal_email;
            $employee->fill($data + ['mname' => null, 'sec_country_code' => null, 'sec_phone_number' => null]);
            if (strcasecmp((string) $previousEmail, (string) $employee->personal_email) !== 0) {
                $employee->forceFill(['onboarding_invitation_version' => (string) Str::uuid(), 'is_doc_link_expired' => true]);
                if ($employee->account_setup_token_hash !== null) {
                    $employee->forceFill(['account_setup_expires_at' => now()->subSecond()]);
                }
            }
            $employee->save();
            $employee->user?->update(['name' => $employee->fullName]);
        });
    }

    /**
     * Saves the validated emergency contacts for the employee.
     */
    public function updateEmergencyDetails(Employee $employee, array $data): void
    {
        DB::transaction(fn () => Employee::query()->lockForUpdate()->findOrFail($employee->id)->update($data));
    }

    /**
     * Saves the employee's postal address and clears omitted optional address lines.
     */
    public function updateAddressDetails(Employee $employee, array $data): void
    {
        DB::transaction(fn () => Employee::query()->lockForUpdate()->findOrFail($employee->id)
            ->update($data + ['address_line_2' => null, 'address_line_3' => null, 'area' => null]));
    }

    /**
     * Updates the department, team, designation, and manager assignments for the employee.
     */
    public function updateWorkDetails(Employee $employee, array $data): void
    {
        DB::transaction(function () use ($employee, $data) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            abort_if($employee->exit_type !== null, 422, 'Organization details cannot be changed after separation is recorded.');
            $employee->update($data + ['sub_manager_id' => null, 'people_manager' => null]);
        });
    }

    /**
     * Applies employment terms and office assignments while checking office capacity and protecting active probation.
     */
    public function updateAdditionalWorkDetails(Employee $employee, array $data): void
    {
        DB::transaction(function () use ($employee, $data) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if ($employee->last_working_date && $employee->last_working_date < Carbon::parse($data['joining_date'])->toDateString()) {
                throw ValidationException::withMessages(['joining_date' => 'The joining date cannot be after the last working date.']);
            }
            abort_if($employee->exit_type !== null, 422, 'Employment details cannot be changed after separation is recorded.');
            $primaryId = $data['primary_hq_id'] ?? $employee->primary_hq_id;
            $primary = $primaryId ? Headquarter::query()->lockForUpdate()->findOrFail($primaryId) : null;
            $remote = (bool) ($data['is_wfh'] ?? $employee->is_wfh);
            if ($primary?->capacity !== null && ! $remote && ($employee->is_wfh || $primary->id !== $employee->primary_hq_id)
                && $primary->primaryOnSiteEmployees()->count() >= $primary->capacity) {
                throw ValidationException::withMessages(['primary_hq_id' => 'The selected office is already full.']);
            }

            if ($employee->status !== EmployeeStatus::Onboarding && array_key_exists('probation_period_days', $data)
                && (int) $data['probation_period_days'] !== (int) $employee->probation_period_days) {
                throw ValidationException::withMessages(['probation_period_days' => 'Use the probation operations to change active probation.']);
            }
            $employee->fill(Arr::only($data, ['joining_date', 'employment_type', 'appointment_date', 'primary_hq_id', 'secondary_hq_id']) + ['is_wfh' => $remote]);
            if ($employee->status === EmployeeStatus::Onboarding) {
                $employee->fill($this->probation->terms($employee, $data));
            }
            $employee->save();

        });
    }

    /**
     * Updates employee banking and statutory identifiers and clears omitted banking fields covered by the update.
     */
    public function updateBankDetails(Employee $employee, array $data): void
    {
        DB::transaction(fn () => Employee::query()->lockForUpdate()->findOrFail($employee->id)->update($data + array_fill_keys(['account_number', 'upi_id', 'ifsc_code', 'bank_name', 'branch_name'], null)));
    }

    /**
     * Stores the employee's annual cost to company for use by HR and salary workflows.
     */
    public function updateSalaryDetails(Employee $employee, array $data): void
    {
        DB::transaction(fn () => Employee::query()->lockForUpdate()->findOrFail($employee->id)
            ->update(['ctc' => $data['ctc'] ?? null]));
    }

    /**
     * Changes the employee's employment type to full-time.
     */
    public function convertToEmployee(int $id): void
    {
        DB::transaction(fn () => Employee::query()->lockForUpdate()->findOrFail($id)
            ->update(['employment_type' => EmploymentType::FTE]));
    }
}
