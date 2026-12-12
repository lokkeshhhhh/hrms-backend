<?php

namespace App\Services\Employee;

use App\Actions\DateCalculator;
use App\Models\Employee;
use App\Models\LeaveQuota;
use App\Models\LeaveType;
use App\Models\Setting;
use Carbon\Carbon;

final class EmploymentSetupService
{
    public function __construct(private readonly DateCalculator $dates) {}

    public function appointmentDate(string $joiningDate, int $probationDays): string
    {
        $date = Carbon::parse($joiningDate);
        if ($probationDays > 0) {
            $date = $this->dates->execute($date->addDays($probationDays));
        }

        return $date->toDateString();
    }

    /** Initialize employment records while the caller is creating or locking the employee. */
    public function initialize(Employee $employee): void
    {
        foreach (LeaveType::where('status', true)->pluck('id') as $typeId) {
            LeaveQuota::firstOrCreate(['employee_id' => $employee->id, 'leave_type_id' => $typeId], ['credit' => 0]);
        }

        $settingId = (int) config('variable.default_project_ids');
        if ($settingId < 1) {
            return;
        }

        $setting = Setting::find($settingId);
        foreach (array_unique(array_filter(explode(',', $setting?->value ?? ''))) as $projectId) {
            $employee->projectEmployees()->firstOrCreate(['project_id' => $projectId]);
        }
    }
}
