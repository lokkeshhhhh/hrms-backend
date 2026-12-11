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
            'fname' => 'required|max:191',
            'mname' => 'nullable|max:191',
            'lname' => 'required|max:191',
            'pri_country_code' => 'required',
            'pri_phone_number' => 'required|numeric|min:10',
            'gender' => 'required',
            'dob' => 'required|date',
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
