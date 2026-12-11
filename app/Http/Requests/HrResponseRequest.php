<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class HrResponseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        $this->merge([
            'availability' => $this->has('availability') ? (int) $this->availability : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'refer_by' => 'required|exists:users,id',
            'total_experience' => 'required|numeric|min:0',
            'experience' => 'required|numeric|min:0',
            'current_location' => 'required|string|max:191',
            'home_location' => 'required|string|max:191',
            'ready_to_relocate' => 'required|in:0,1',
            'employment_status' => 'required|string|in:employed,unemployed',
            'job_change_reason_id' => 'required|exists:dropdowns,id',
            'availability' => 'required|integer|min:0|max:91',
            'current_ctc' => 'required|numeric|min:0',
            'current_in_hand' => 'required|numeric|min:0',
            'expected_ctc' => 'required|numeric|min:0',
            'lead_status_id' => 'required|exists:dropdowns,id',
            'current_company' => 'nullable|string|max:191',
            'current_designation' => 'nullable|string|max:191',
            'previous_company' => 'nullable|string|max:191',
            'has_offer_in_hand' => 'required|in:Yes,No',
            'offer_in_hand' => 'nullable|required_if:has_offer_in_hand,Yes|numeric|min:0',
        ];
    }
}
