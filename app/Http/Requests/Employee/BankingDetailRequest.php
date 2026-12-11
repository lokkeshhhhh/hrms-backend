<?php

namespace App\Http\Requests\Employee;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BankingDetailRequest extends FormRequest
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
            'pan' => [
                'required',
                'regex:/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/i',
                Rule::unique('employees', 'pan')->where(function ($query) {
                    $query->whereIn('status', ['1', '2']);
                })->ignore($this->id),
            ],
            'uan_number' => 'nullable|digits:12',
            'esic_number' => 'nullable|digits:17',
        ];
    }

    public function messages()
    {
        return [
            'pan.regex' => 'Please enter valid PAN',
            'pan.required' => 'Please enter PAN',
            'pan.unique' => 'PAN already exists',
            'uan_number.digits' => 'UAN must be exactly 12 digits.',
            'esic_number.digits' => 'ESIC must be exactly 17 digits.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'pan' => strtoupper($this->pan),
        ]);
    }
}
