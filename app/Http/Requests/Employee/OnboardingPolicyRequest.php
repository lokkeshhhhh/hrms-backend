<?php

namespace App\Http\Requests\Employee;

use App\Services\Employee\OnboardingReadinessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class OnboardingPolicyRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'minimum_references' => 'required|integer|between:0,10',
            'require_verified_references' => 'required|boolean',
            'required_employment_fields' => 'present|array|list',
            'required_employment_fields.*' => ['required', 'distinct', Rule::in(OnboardingReadinessService::EMPLOYMENT_FIELDS)],
            'require_hr_approval' => 'required|boolean',
            'require_manager_approval' => 'required|boolean',
            'policy_required_from' => 'required|in:provision,activate,complete',
            'allow_pre_joining_access' => 'required|boolean',
            'require_enabled_account_for_completion' => 'required|boolean',
            'work_email_domains' => 'present|array|list|max:20',
            'work_email_domains.*' => 'required|string|distinct:ignore_case|max:189|regex:/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/iD',
            'access_during_notice' => 'required|boolean',
        ];
    }
}
