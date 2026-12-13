<?php

namespace App\Http\Requests\Employee;

use App\Enums\Employee\EmploymentType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class AdditionalWorkDetailRequest extends EmployeeDetailsRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'joining_date' => 'required|date',
            'employment_type' => ['required', Rule::enum(EmploymentType::class)],
            'is_probation' => $this->probationFlagRules(),
            'probation_period_days' => 'sometimes|required|integer|between:0,32767',
            'appointment_date' => 'sometimes|nullable|date',
            'primary_hq_id' => ['nullable', 'integer', Rule::exists('headquarters', 'id')->withoutTrashed()],
            'secondary_hq_id' => ['nullable', 'integer', 'different:primary_hq_id', Rule::exists('headquarters', 'id')->withoutTrashed()],
            'is_wfh' => 'sometimes|boolean',
            'employee_code' => 'prohibited',
            'work_email' => 'prohibited',
        ];
    }
}
