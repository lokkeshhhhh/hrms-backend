<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LeaveTypeRequest extends FormRequest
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
            'name' => 'required|max:191|unique:leave_types,name,'.$this->id,
            'is_admin_only' => 'nullable|numeric|in:0,1',
            'employee_monthly_quota' => 'required|numeric|min:0',
            'intern_monthly_quota' => 'required|numeric|min:0',
            'contract_hiree_monthly_quota' => 'required|numeric|min:0',
        ];
    }

    public function prepareForValidation()
    {
        $this->merge(['name' => ucwords($this->name)]);
    }
}
