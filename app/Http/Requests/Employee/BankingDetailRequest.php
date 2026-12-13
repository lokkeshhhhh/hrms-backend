<?php

namespace App\Http\Requests\Employee;

use App\Enums\Employee\EmployeeStatus;
use Illuminate\Validation\Rule;

class BankingDetailRequest extends EmployeeDetailsRequest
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
            'pan_number' => [
                'required',
                'regex:/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/i',
                Rule::unique('employees', 'pan_number')->where(function ($query) {
                    $query->whereIn('status', [EmployeeStatus::Active->value, EmployeeStatus::Onboarding->value]);
                })->ignore($this->route('employee')),
            ],
            'gst_number' => 'sometimes|nullable|string|max:15',
            'account_holder_name' => 'nullable|string|max:191',
            'account_number' => 'nullable|digits_between:1,34',
            'upi_id' => 'nullable|string|max:191',
            'ifsc_code' => 'nullable|string|max:191',
            'bank_name' => 'nullable|string|max:191',
            'branch_name' => 'nullable|string|max:191',
            'uan_number' => 'nullable|string|digits:12',
            'esic_number' => 'nullable|string|digits:17',
        ];
    }

    public function messages()
    {
        return [
            'pan_number.regex' => 'Please enter valid PAN',
            'pan_number.required' => 'Please enter PAN',
            'pan_number.unique' => 'PAN already exists',
            'uan_number.digits' => 'UAN must be exactly 12 digits.',
            'esic_number.digits' => 'ESIC must be exactly 17 digits.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'pan_number' => is_string($this->input('pan_number')) ? strtoupper($this->input('pan_number')) : $this->input('pan_number'),
        ]);
    }
}
