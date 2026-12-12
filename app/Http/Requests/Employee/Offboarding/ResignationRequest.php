<?php

namespace App\Http\Requests\Employee\Offboarding;

use App\Enums\Employee\ExitType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ResignationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id' => 'required|integer|min:1',
            'exit_type' => [Rule::requiredIf($this->routeIs('employee.resignationProcess') || $this->user()->hasRole('admin')), 'nullable', Rule::enum(ExitType::class)],
            'resignation_date' => 'nullable|date',
            'opted_for_buyout' => 'nullable|boolean',
            'buyout_amount' => 'nullable|numeric|min:0|max:99999999.99',
            'resignation_acceptance_date' => 'nullable|date',
            'notice_period_duration' => 'nullable|integer|between:0,32767',
            'deboarding_date' => 'required|date',
            'fnf_date' => 'nullable|date',
        ];
    }
}
