<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $rules = [
            'fname' => 'required|max:255',
            'mname' => 'nullable|max:255',
            'lname' => 'required|max:255',
            'guardian_name' => 'required|max:255',
            'designation_id' => 'required',
            'department_id' => 'required',
            'joining_date' => 'required',
            'pri_country_code' => 'required',
            'pri_phone_number' => 'required|numeric|min:10',
            'address' => 'required',
            'city' => 'required',
            'state' => 'required',
            'country' => 'required',
            'zip_code' => 'required',
            'pan' => ['required', Rule::unique('employees', 'pan')->where(function ($query) {
                $query->where('status', true);
            })->ignore($this->id)],
            'dob' => 'required',
            'basic_salary' => 'required',
            'probation_period' => 'required_if:is_probation,1',
            'uan_number' => 'nullable|digits:12',
            'esic_number' => 'nullable|digits:17',
        ];

        if ($this->routeIs('employee.store')) {
            $rules['employee_id'] = 'required|unique:employees,employee_id';
            $rules['email_address'] = [
                'required', 'email', Rule::unique('users', 'email')->where(function ($query) {
                    $query->where('status', true);
                }),
            ];
        }

        return $rules;
    }

    public function messages()
    {
        return [
            'employee_id.required' => 'Please enter Employee Id',
            'email_address.required' => 'Please enter email address',
            'email_address.email' => 'Please enter a valid email address',
            'fname.required' => 'Please enter first name',
            'lname.required' => 'Please enter last name',
            'guardian_name.required' => 'Please enter father / guardian name',
            'designation_id.required' => 'Please select designation',
            'department_id.required' => 'Please select department',
            'joining_date.required' => 'Please enter joining date',
            'pri_country_code.required' => 'Please enter primary country_code',
            'pri_phone_number.required' => 'Please enter primary phone number',
            'address.required' => 'Please enter address',
            'city.required' => 'Please enter city name',
            'state.required' => 'Please enter state name',
            'country.required' => 'Please enter country name',
            'zip_code.required' => 'Please enter zip code',
            'pan.required' => 'Please enter pan',
            'pan.unique' => 'PAN already exists',
            'dob.required' => 'Please enter dob',
            'basic_salary.required' => 'Please enter basic salary',
            'probation_period.required_if' => 'Please enter probation period (in days).',
            'uan_number.digits' => 'UAN must be exactly 12 digits.',
            'esic_number.digits' => 'ESIC must be exactly 17 digits.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->routeIs('employee.store')) {
            $emailAddress = strpos($this->email_address, '@') ?
                (explode('@', $this->email_address)[0].'@lancersglobal.co.in') : ($this->email_address.'@lancersglobal.co.in');

            $this->merge([
                'email_address' => $emailAddress,
            ]);
        }
    }
}
