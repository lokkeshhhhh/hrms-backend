<?php

namespace App\Http\Requests\Leaves;

use App\Enums\Leaves\LeaveCalendar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class LeavePolicyRequest extends FormRequest
{
    public function rules(): array
    {
        $presence = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'code' => [$this->isMethod('POST') ? 'required' : 'prohibited', 'string', 'max:64', 'regex:/^[a-z][a-z0-9_]*$/D'],
            'name' => [$presence, 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'effective_from' => [$presence, 'date_format:Y-m-d'],
            'effective_until' => ['nullable', 'date_format:Y-m-d'],
            'is_default' => ['boolean'],
            'calendar' => [Rule::enum(LeaveCalendar::class)],
            'start_month' => ['integer', 'between:1,12'],
            'start_day' => ['integer', 'between:1,31'],
        ];
    }
}
