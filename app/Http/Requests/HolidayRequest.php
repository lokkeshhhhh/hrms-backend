<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HolidayRequest extends FormRequest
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
        $rules = [
            'occasion' => 'required|max:191',
            'date' => 'required|date_format:Y-m-d',
        ];

        if ($this->routeIs('holiday.store')) {
            $rules['applicable_to'] = 'required|array';
            $rules['applicable_to.*'] = [Rule::in([1, 2])];
        }

        return $rules;
    }

    public function messages()
    {
        return [
            'occasion.required' => 'The occasion field is required.',
            'occasion.max' => 'The occasion field may not be greater than 191 characters.',
            'date.required' => 'The date field is required.',
            'date.date_format' => 'The date field does not match the format Y-m-d.',
            'applicable_to.required' => 'Please select at least one.',
            'applicable_to.array' => 'Invalid selection.',
            'applicable_to.*.in' => 'Selection does not match either for client or for an employee.',
        ];
    }

    public function prepareForValidation(): void
    {
        if ($this->routeIs('holiday.store')) {
            $applicableTo = array_map(fn (string $value) => (int) $value, (is_array($this->applicable_to) ? $this->applicable_to : []));
            if ((! $this->user()->hasRole('admin')) && count($applicableTo) < 1) {
                $applicableTo = [1];
            }
        }

        $this->merge([
            'is_discretionary' => boolval($this->is_discretionary),
            'applicable_to' => $applicableTo ?? null,
        ]);
    }
}
