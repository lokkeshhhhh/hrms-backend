<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeUpdateRequest extends FormRequest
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
            'address' => 'required',
            'basic_salary' => 'required',
            'blood_group' => 'required|max:191',
            'city' => 'required|max:191',
            'country' => 'required|max:191',
            'department_id' => 'required|exists:departments,id',
            'designation_id' => 'required|exists:designations,id',
            'dob' => 'required|date',
            'emergency_contact_country_code' => 'required',
            'emergency_contact_name' => 'required|max:191',
            'emergency_contact_number' => 'required|numeric|min:10',
            'emergency_contact_relation' => 'required|max:191',
            'fname' => 'required|max:191',
            'joining_date' => 'required|date',
            'lname' => 'required|max:191',
            'pan' => [
                'required',
                'regex:/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/i',
                Rule::unique('employees', 'pan')->where(function ($query) {
                    $query->whereIn('status', ['1', '2']);
                })->ignore($this->id),
            ],
            'pri_country_code' => 'required',
            'pri_phone_number' => 'required|numeric|min:10',
            'probation_period' => 'required|integer|min:0',
            'reporting_manager_id' => 'required|exists:employees,user_id',
            'role_id' => 'required|exists:roles,id',
            'state' => 'required|max:191',
            'sub_department_id' => 'required|exists:sub_departments,id',
            'zip_code' => 'required|max:191',
            'uan_number' => 'nullable|digits:12',
            'esic_number' => 'nullable|digits:17',
        ];
        if (is_null($this->employee->user_id)) {
            $rules['email_address'] = [
                'required',
                'email',
                Rule::unique('users', 'email')->where(function ($query) {
                    $query->whereIn('status', ['1', '2']);
                }),
            ];
            $rules['employee_id'] = 'required|unique:employees,employee_id,'.$this->id;
        }

        return $rules;
    }

    public function messages()
    {
        return [
            'address.required' => 'Please enter address',
            'basic_salary.required' => 'Please enter basic salary',
            'blood_group.required' => 'Please specify blood group',
            'blood_group.max' => 'Field cannot be longer than 191 characters',
            'city.required' => 'Please enter city name',
            'city.max' => 'City cannot be longer than 191 characters',
            'country.required' => 'Please enter country name',
            'country.max' => 'Country cannot be longer than 191 characters',
            'department_id.required' => 'Please select department',
            'department_id.exists' => 'Department does not exist',
            'designation_id.required' => 'Please select designation',
            'designation_id.exists' => 'Designation does not exist',
            'dob.required' => 'Please enter date of birth',
            'dob.date' => 'DoB must be a valid date',
            'emergency_contact_country_code.required' => 'Please specify country code of emergency contact person',
            'emergency_contact_name.required' => 'Please specify name of the person to contact in emergency',
            'emergency_contact_name.max' => 'Field cannot be longer than 191 characters',
            'emergency_contact_number.required' => 'Please specify contact person\'s number',
            'emergency_contact_number.numeric' => 'Contact person\'s number must be a numeric value',
            'emergency_contact_number.min' => 'Contact person\'s number must be minimum 10 numbers',
            'emergency_contact_relation.required' => 'Please specify relation to emergency contact person',
            'emergency_contact_relation.max' => 'Field cannot be longer than 191 characters',
            'fname.required' => 'Please enter first name',
            'fname.max' => 'First name cannot be longer than 191 characters',
            'joining_date.required' => 'Please enter joining date',
            'joining_date.date' => 'Joining date must be a valid date',
            'lname.required' => 'Please enter last name',
            'lname.max' => 'Last name cannot be longer than 191 characters',
            'pan.regex' => 'Please enter valid PAN',
            'pan.required' => 'Please enter PAN',
            'pan.unique' => 'PAN already exists',
            'pri_country_code.required' => 'Please enter primary country_code',
            'pri_phone_number.required' => 'Please enter primary phone number',
            'pri_phone_number.numeric' => 'Phone number must be a numeric value',
            'pri_phone_number.min' => 'Phone number must be minimum 10 numbers',
            'probation_period.required' => 'Please enter probation period (in days)',
            'probation_period.integer' => 'Invalid probation period',
            'probation_period.min' => 'Probation period cannot be less than 0',
            'reporting_manager_id.required' => 'Please select Reporting Manager',
            'reporting_manager_id.exists' => 'Reporting Manager does not exist',
            'role_id.required' => 'Please select a role',
            'role_id.exists' => 'Role does not exist',
            'state.required' => 'Please enter state name',
            'state.max' => 'State cannot be longer than 191 characters',
            'sub_department_id.required' => 'Please select Sub Department',
            'sub_department_id.exists' => 'Sub Department does not exist',
            'zip_code.required' => 'Please enter zip code',
            'zip_code.max' => 'ZIP cannot be longer than 191 characters',

            'employee_id.required' => 'Please enter Employee ID',
            'employee_id.unique' => 'Employee ID already exists',
            'email_address.required' => 'Please enter email address',
            'email_address.email' => 'Please enter a valid email address',
            'email_address.unique' => 'Email already exists',
            'uan_number.digits' => 'UAN must be exactly 12 digits.',
            'esic_number.digits' => 'ESIC must be exactly 17 digits.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $emailAddress = null;
        if (isset($this->email_address)) {
            $emailAddress = strpos($this->email_address, '@') ?
                (explode('@', $this->email_address)[0].'@lancersglobal.co.in') : ($this->email_address.'@lancersglobal.co.in');
        }

        $this->merge([
            'email_address' => $emailAddress,
            'employee_id' => isset($this->employee_id) ? strtoupper($this->employee_id) : null,
            'pan' => strtoupper($this->pan),
        ]);
    }
}
