<?php

namespace App\Http\Requests\Employee;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InitialEmployeeCreationRequest extends FormRequest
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
            'fname' => 'required|string|max:191',
            'mname' => 'nullable|string|max:191',
            'lname' => 'required|string|max:191',
            'personal_email' => 'required|email|max:191',
            'pri_country_code' => 'required|integer|between:1,99999|exists:countries,phonecode',
            'pri_phone_number' => 'required|digits_between:10,20',
            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id')->where(function (Builder $query) {
                    $query->where('status', 1);
                }),
            ],
            'sub_department_id' => [
                'required',
                'integer',
                Rule::exists('sub_departments', 'id')->where(function (Builder $query) {
                    $query->where('status', 1)->where('department_id', (int) $this->input('department_id'));
                }),
            ],
            'designation_id' => [
                'required',
                'integer',
                Rule::exists('designations', 'id')->where(function (Builder $query) {
                    $query->where('status', 1)->where('department_id', (int) $this->input('department_id'));
                }),
            ],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('guard_name', 'web')],
            'joining_date' => 'required|date',
            'probation_period' => 'required|integer|between:0,32767',
            'appointment_date' => 'required|date',
            'ctc' => 'nullable|numeric|min:0|max:9999999999.99',
        ];
    }

    public function messages(): array
    {
        return [
            'fname.required' => 'First name field is required',
            'fname.max' => 'Field cannot be more than 191 characters long',
            'mname.max' => 'Field cannot be more than 191 characters long',
            'lname.required' => 'Last name field is required',
            'personal_email.required' => 'Personal email field is required',
            'personal_email.email' => 'Field must be a valid email',
            'personal_email.max' => 'Field cannot be more than 191 characters long',
            'pri_country_code.required' => 'Country code field is required',
            'pri_country_code.exists' => 'Invalid country code',
            'pri_phone_number.required' => 'Phone number field is required',
            'pri_phone_number.numeric' => 'Phone number field can only accept positive numeric values',
            'pri_phone_number.integer' => 'Phone number field can only accept positive numeric values',
            'pri_phone_number.min_digits' => 'Field cannot be less than 10 numbers',
            'department_id.required' => 'Department field is required',
            'department_id.exists' => 'Invalid department field value',
            'sub_department_id.required' => 'Sub department field is required',
            'sub_department_id.exists' => 'Invalid sub department field value',
            'designation_id.required' => 'Designation field is required',
            'designation_id.exists' => 'Invalid designation field value',
            'joining_date.required' => 'Joining date field is required',
            'joining_date.date' => 'Field must be a valid date',
            'role_id.required' => 'Role is required',
            'role_id.exists' => 'Invalid role',
            'probation_period.required' => 'Probation period is required',
            'probation_period.integer' => 'Invalid probation period',
            'probation_period.min' => 'Probation period cannot be less than 0',
            'appointment_date.required' => 'Appointment date field is required',
            'appointment_date.date' => 'Field must be a valid date',
        ];
    }
}
