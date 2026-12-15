<?php

namespace App\Http\Requests\Leaves;

use App\Enums\Employee\EmploymentType;
use App\Enums\Leaves\AllocationFrequency;
use App\Enums\Leaves\AllocationMethod;
use App\Enums\Leaves\ApprovalMode;
use App\Enums\Leaves\ApprovalTiming;
use App\Enums\Leaves\EmergencyAction;
use App\Enums\Leaves\EmergencyCounting;
use App\Enums\Leaves\ExtraWorkingCompensation;
use App\Enums\Leaves\TimelogAction;
use App\Enums\Leaves\WorkingDayRestriction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class LeavePolicyRuleRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'leave_type_id' => [$this->isMethod('POST') ? 'required' : 'prohibited', 'integer', 'exists:leave_types,id'],
            'rejection_leave_type_id' => ['nullable', 'integer', 'exists:leave_types,id'],
            'allocation_day' => ['integer', 'between:1,31'],
            'carry_forward_percentage' => ['nullable', 'numeric', 'between:0,100', 'decimal:0,2'],
            'min_approved_timelog_hours' => ['numeric', 'between:0,24', 'decimal:0,2'],
            'min_duration' => ['numeric', 'between:0.5,366', 'decimal:0,2'],
            'sandwich_min_surrounding' => ['numeric', 'between:0.5,366', 'decimal:0,2'],
            'allocation_frequency' => [Rule::enum(AllocationFrequency::class)],
            'allocation_method' => [Rule::enum(AllocationMethod::class)],
            'approval_mode' => [Rule::enum(ApprovalMode::class)],
            'approval_timing' => [Rule::enum(ApprovalTiming::class)],
            'emergency_counting' => [Rule::enum(EmergencyCounting::class)],
            'emergency_exceeded_action' => [Rule::enum(EmergencyAction::class)],
            'timelog_action' => [Rule::enum(TimelogAction::class)],
            'working_day_restriction' => [Rule::enum(WorkingDayRestriction::class)],
            'extra_working_compensation' => ['nullable', Rule::enum(ExtraWorkingCompensation::class)],
            'seniority' => ['nullable', 'array', 'list', 'max:30'],
            'seniority.*' => ['required', 'array:service_days,annual_quota'],
            'seniority.*.service_days' => ['required', 'integer', 'distinct', 'between:1,40000'],
            'seniority.*.annual_quota' => ['required', 'numeric', 'between:0,366', 'decimal:0,2'],
            'eligibility' => ['nullable', 'array:genders,employment_types,employee_uuids'],
            'eligibility.genders' => ['array', 'list', 'min:1', 'max:20'],
            'eligibility.genders.*' => ['required', 'string', 'distinct', 'max:100'],
            'eligibility.employment_types' => ['array', 'list', 'min:1'],
            'eligibility.employment_types.*' => ['required', 'integer', 'distinct', Rule::enum(EmploymentType::class)],
            'eligibility.employee_uuids' => ['array', 'list', 'min:1', 'max:1000'],
            'eligibility.employee_uuids.*' => ['required', 'uuid', 'distinct', 'exists:employees,uuid'],
            'blackouts' => ['nullable', 'array', 'list', 'max:100'],
            'blackouts.*' => ['required', 'array:from,until'],
            'blackouts.*.from' => ['required', 'date_format:Y-m-d'],
            'blackouts.*.until' => ['required', 'date_format:Y-m-d', 'after_or_equal:blackouts.*.from'],
            'approval_levels' => ['nullable', 'array', 'list', 'min:1', 'max:10'],
            'approval_levels.*' => ['required', Rule::in(['manager', 'hr'])],
        ];

        foreach ([
            'requires_quota', 'allow_negative_balance', 'prorate_joining', 'prorate_exit', 'accrue_during_probation',
            'accrue_during_notice', 'allow_carry_forward', 'carry_forward_negative', 'allow_encashment', 'allow_next_year_booking',
            'allow_during_probation', 'allow_during_notice', 'admin_only', 'restrict_permanent_wfh', 'allow_half_day',
            'allow_backdated', 'reason_required', 'attachment_required', 'allow_emergency', 'emergency_attachment_required',
            'sandwich_enabled', 'sandwich_weekly_offs', 'sandwich_holidays', 'sandwich_across_types', 'requires_sanction',
            'rejection_reason_required', 'allow_override', 'allow_self_approval', 'allow_edit', 'allow_approved_edit', 'allow_cancel',
            'cancellation_requires_approval', 'timelogs_required', 'clock_in_allowed', 'geofencing_exempt',
            'restrict_discretionary_holidays', 'allow_birthday', 'allow_custom_discretionary',
        ] as $field) {
            $rules[$field] = ['boolean'];
        }
        $rules['annual_quota'] = ['numeric', 'between:0,366', 'decimal:0,2'];
        foreach (['max_accumulated_balance', 'negative_balance_limit', 'max_carry_forward', 'max_encashment',
            'max_consecutive_duration', 'max_monthly_usage', 'max_annual_usage', 'attachment_after_duration',
            'max_monthly_emergency', 'max_emergency_duration', 'additional_approval_after'] as $field) {
            $rules[$field] = ['nullable', 'numeric', 'between:0,366', 'decimal:0,2'];
        }
        foreach (['min_service_days', 'min_advance_notice', 'cancellation_notice_days'] as $field) {
            $rules[$field] = ['integer', 'between:0,36500'];
        }
        foreach (['max_advance_days', 'max_backdated_days', 'max_monthly_applications', 'escalation_days'] as $field) {
            $rules[$field] = ['nullable', 'integer', 'between:1,36500'];
        }

        return $rules;
    }
}
