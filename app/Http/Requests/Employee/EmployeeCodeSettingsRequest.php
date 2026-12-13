<?php

namespace App\Http\Requests\Employee;

use App\Services\Employee\EmployeeIdService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class EmployeeCodeSettingsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Laravel normalizes empty form values to null before the request reaches validation.
        if ($this->exists('separator') && $this->input('separator') === null) {
            $this->merge(['separator' => '']);
        }
    }

    public function rules(): array
    {
        return [
            'format' => ['required', Rule::in([...array_keys(EmployeeIdService::FORMATS), 'custom'])],
            'components' => 'required_if:format,custom|array|list|min:1|max:11',
            'components.*' => ['required', 'distinct', Rule::in(EmployeeIdService::COMPONENTS)],
            'separator' => ['present', Rule::in(['', '-', '_', '/'])],
            'start' => 'required|integer|between:1,999999999999',
            'padding' => 'required|integer|between:1,12',
            'scope' => ['required', Rule::in(['organization', 'department', 'office', 'employment_type'])],
            'reset' => ['required', Rule::in(['never', 'yearly', 'monthly'])],
            'mode' => ['required', Rule::in(['automatic', 'manual', 'automatic_with_override'])],
            'company' => 'nullable|string|regex:/^[A-Z0-9]{1,24}$/iD',
            'prefix' => 'nullable|string|regex:/^[A-Z0-9]{1,24}$/iD',
            'suffix' => 'nullable|string|regex:/^[A-Z0-9]{1,24}$/iD',
        ];
    }
}
