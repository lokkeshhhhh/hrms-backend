<?php

namespace App\Http\Requests;

use App\Enums\Leaves\HolidayAudience;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HolidayRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->routeIs('leaves.holidays.store') && ! $this->user()->can('leave.read_all')) {
            $this->merge(['applicable_to' => [HolidayAudience::Employee->value]]);
        }
    }

    public function rules(): array
    {
        return [
            'occasion' => ['required', 'string', 'max:191'],
            'date' => ['required', 'date_format:Y-m-d'],
            'is_discretionary' => ['nullable', 'boolean'],
            'applicable_to' => [$this->routeIs('leaves.holidays.store') ? 'required' : 'prohibited', 'array', 'list', 'min:1'],
            'applicable_to.*' => ['required', 'integer', 'distinct', Rule::enum(HolidayAudience::class)],
        ];
    }
}
