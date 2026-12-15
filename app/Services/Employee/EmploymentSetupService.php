<?php

namespace App\Services\Employee;

use App\Models\Employee;
use App\Models\LeavePolicy;
use App\Models\Setting;
use App\Services\Leaves\LeaveAccrualService;
use App\Services\Leaves\LeavePolicyService;
use Illuminate\Support\Facades\Schema;

final class EmploymentSetupService
{
    /** Initialize employment records while the caller is creating or locking the employee. */
    public function initialize(Employee $employee): void
    {
        $this->initializeLeaveQuotas($employee);
        $this->initializeDefaultProjects($employee);
    }

    public function initializeLeaveQuotas(Employee $employee): void
    {
        if (Schema::hasTable('leave_policies')) {
            app(LeaveAccrualService::class)->initialize($employee, today()->toDateString());
        }
    }

    public function assignLeavePolicy(Employee $employee, ?int $policyId = null, ?int $actor = null): void
    {
        if (! Schema::hasTable('leave_policies')) {
            return;
        }
        $date = $employee->joining_date ?? today()->toDateString();
        $policies = app(LeavePolicyService::class);
        $policy = $policyId ? LeavePolicy::findOrFail($policyId) : $policies->resolve($employee, $date);
        if ($policy) {
            $policies->assign($employee, $policy, ['effective_from' => $date], $actor);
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
