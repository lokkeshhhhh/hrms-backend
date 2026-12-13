<?php

namespace App\Http\Requests\Employee;

use Illuminate\Contracts\Validation\ValidationRule;

class EmergencyDetailRequest extends EmployeeDetailsRequest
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
        return $this->emergencyContactRules(true) + [
            'blood_group' => 'sometimes|nullable|string|max:5',
        ];
    }

    public function messages()
    {
        return [
            'emergency_contact_country_code.required' => 'Please specify country code of emergency contact person',
            'emergency_contact_name.required' => 'Please specify name of the person to contact in emergency',
            'emergency_contact_name.max' => 'Field cannot be longer than 191 characters',
            'emergency_contact_number.required' => 'Please specify contact person\'s number',
            'emergency_contact_relation.required' => 'Please specify relation to emergency contact person',
            'emergency_contact_relation.max' => 'Field cannot be longer than 191 characters',
        ];
    }
}
