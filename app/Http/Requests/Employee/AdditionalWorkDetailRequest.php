<?php

namespace App\Http\Requests\Employee;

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
        $rules = $this->employmentRules() + [
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->withoutTrashed()->where('guard_name', 'web')],
            'joining_date' => 'required|date',
            'is_probation' => $this->probationFlagRules(),
            'probation_period_days' => 'required|integer|between:0,32767',
            'appointment_date' => 'required|date',
            'primary_hq_id' => ['required', 'integer', Rule::exists('headquarters', 'id')->withoutTrashed()],
            'secondary_hq_id' => ['nullable', 'integer', 'different:primary_hq_id', Rule::exists('headquarters', 'id')->withoutTrashed()],
            'is_wfh' => 'sometimes|boolean',
            'is_hidden' => 'sometimes|boolean',
        ];

        if (is_null($this->employee->user_id)) {
            $rules['work_email'] = [
                'required',
                'email',
                'max:191',
                Rule::unique('users', 'email'),
            ];
            $rules['employee_code'] = ['required', 'string', 'max:191', Rule::unique('employees', 'employee_code')->ignore($this->route('employee'))];
        }

        return $rules;
    }

    public function messages()
    {
        return [
            'appointment_date.required' => 'Please enter appointment date',
            'appointment_date.date' => 'Appointment date must be a valid date',
            'work_email.email' => 'Please enter a valid email address',
            'work_email.required' => 'Please enter email address',
            'work_email.unique' => 'Email already exists',
            'employee_code.required' => 'Please enter Employee ID',
            'employee_code.unique' => 'Employee ID already exists',
            'joining_date.date' => 'Joining date must be a valid date',
            'joining_date.required' => 'Please enter joining date',
            'probation_period_days.integer' => 'Invalid probation period',
            'probation_period_days.min' => 'Probation period cannot be less than 0',
            'probation_period_days.required' => 'Please enter probation period (in days)',
            'role_id.exists' => 'Role does not exist',
            'role_id.required' => 'Please select a role',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $emailAddress = null;
        if (is_string($this->input('work_email')) && $this->input('work_email') !== '') {
            $emailAddress = strpos($this->work_email, '@') ?
                (explode('@', $this->work_email)[0].'@lancersglobal.co.in') : ($this->work_email.'@lancersglobal.co.in');
        }

        $this->merge([
            'work_email' => $emailAddress ? strtolower($emailAddress) : null,
            'employee_code' => is_string($this->input('employee_code')) ? strtoupper($this->input('employee_code')) : $this->input('employee_code'),
        ]);
    }
}
