<?php

namespace App\Services\Employee;

use App\Models\Employee;
use App\Models\LeaveQuota;
use App\Models\LeaveType;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;

final class EmploymentSetupService
{
    /** Initialize employment records while the caller is creating or locking the employee. */
    public function initialize(Employee $employee): void
    {
        $this->initializeLeaveQuotas($employee);
        $this->initializeDefaultProjects($employee);
    }

    /**
     * Creates missing zero-balance quotas for active leave types when the leave module is installed.
     */
    public function initializeLeaveQuotas(Employee $employee): void
    {
        if (Schema::hasTable('leave_types') && Schema::hasTable('leave_quotas')) {
            foreach (LeaveType::where('status', 1)->pluck('id') as $typeId) {
                LeaveQuota::firstOrCreate(['employee_id' => $employee->id, 'leave_type_id' => $typeId], ['credit' => 0]);
            }
        }

    }

    /**
     * Adds the employee to projects listed by the configured default-project setting.
     */
    public function initializeDefaultProjects(Employee $employee): void
    {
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
