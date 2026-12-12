<?php

namespace App\Http\Requests\Employee;

use Illuminate\Contracts\Validation\ValidationRule;

class AddressDetailRequest extends EmployeeDetailsRequest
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
            'address_line_one' => 'required|string|max:5000',
            'address_line_two' => 'nullable|string|max:5000',
            'address_line_three' => 'nullable|string|max:5000',
            'city' => 'required|string|max:191',
            'country' => 'required|string|max:191',
            'state' => 'required|string|max:191',
            'zip_code' => 'required|string|max:191',
        ];
    }

    public function messages()
    {
        return [
            'address_line_one.required' => 'Please enter address',
            'city.required' => 'Please enter city name',
            'city.max' => 'City cannot be longer than 191 characters',
            'country.required' => 'Please enter country name',
            'country.max' => 'Country cannot be longer than 191 characters',
            'state.required' => 'Please enter state name',
            'state.max' => 'State cannot be longer than 191 characters',
            'zip_code.required' => 'Please enter zip code',
            'zip_code.max' => 'ZIP cannot be longer than 191 characters',
        ];
    }
}
