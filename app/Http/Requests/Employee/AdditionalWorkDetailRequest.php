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
        $rules = [
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->withoutTrashed()->where('guard_name', 'web')],
            'joining_date' => 'required|date',
            'is_probation' => $this->probationFlagRules(),
            'probation_period' => 'required|integer|between:0,32767',
            'appointment_date' => 'required|date',
            'pri_headquarter_id' => ['required', 'integer', Rule::exists('headquarters', 'id')->withoutTrashed()],
            'sec_headquarter_id' => ['nullable', 'integer', 'different:pri_headquarter_id', Rule::exists('headquarters', 'id')->withoutTrashed()],
            'is_wfh' => 'sometimes|boolean',
            'is_hidden' => 'sometimes|boolean',
        ];

        if (is_null($this->employee->user_id)) {
            $rules['email_address'] = [
                'required',
                'email',
                'max:191',
                Rule::unique('users', 'email'),
            ];
            $rules['employee_id'] = ['required', 'string', 'max:191', Rule::unique('employees', 'employee_id')->ignore($this->route('employee'))];
        }

        return $rules;
    }

    public function messages()
    {
        return [
            'appointment_date.required' => 'Please enter appointment date',
            'appointment_date.date' => 'Appointment date must be a valid date',
            'email_address.email' => 'Please enter a valid email address',
            'email_address.required' => 'Please enter email address',
            'email_address.unique' => 'Email already exists',
            'employee_id.required' => 'Please enter Employee ID',
            'employee_id.unique' => 'Employee ID already exists',
            'joining_date.date' => 'Joining date must be a valid date',
            'joining_date.required' => 'Please enter joining date',
            'probation_period.integer' => 'Invalid probation period',
            'probation_period.min' => 'Probation period cannot be less than 0',
            'probation_period.required' => 'Please enter probation period (in days)',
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
        if (is_string($this->input('email_address')) && $this->input('email_address') !== '') {
            $emailAddress = strpos($this->email_address, '@') ?
                (explode('@', $this->email_address)[0].'@lancersglobal.co.in') : ($this->email_address.'@lancersglobal.co.in');
        }

        $this->merge([
            'email_address' => $emailAddress ? strtolower($emailAddress) : null,
            'employee_id' => is_string($this->input('employee_id')) ? strtoupper($this->input('employee_id')) : $this->input('employee_id'),
        ]);
    }
}
