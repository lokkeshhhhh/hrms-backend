<?php

namespace App\Http\Requests\Employee;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PersonalDetailRequest extends FormRequest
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
            'pri_country_code' => 'required|integer|between:1,99999',
            'pri_phone_number' => 'required|digits_between:10,20',
            'gender' => 'required|string|max:191',
            'age' => 'nullable|integer|between:0,130',
            'sec_country_code' => 'nullable|integer|between:1,99999',
            'sec_phone_number' => 'nullable|digits_between:5,20',
            'dob' => 'required|date|before:today',
            'personal_email' => 'required|email|max:191',
        ];
    }

    public function messages()
    {
        return [
            'fname.required' => 'Please enter first name',
            'fname.max' => 'First name cannot be longer than 191 characters',
            'mname.max' => 'Middle name cannot be longer than 191 characters',
            'lname.required' => 'Please enter last name',
            'lname.max' => 'Last name cannot be longer than 191 characters',
            'personal_email.required' => 'Please enter email address',
            'personal_email.email' => 'Please enter a valid email address',
            'personal_email.max' => 'Email cannot be longer than 191 characters',
            'gender.required' => 'Gender field is required',
            'dob.required' => 'Please enter date of birth',
            'dob.date' => 'DoB must be a valid date',
        ];
    }
}
