<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DesignationRequest extends FormRequest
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
        $name = Rule::unique('designations', 'name')->ignore($this->route('designation')?->getKey());

        $rules = [
            'name' => ['required', 'string', 'max:191', $name],
            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id')->where(function (Builder $query) {
                    $query->where('status', 1);
                }),
            ],
            'sub_department_id' => [
                'nullable',
                'integer',
                Rule::exists('sub_departments', 'id')->where(function (Builder $query) {
                    $query->where('status', 1)->where('department_id', $this->integer('department_id'));
                }),
            ],
            'threshold_low_salary' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'threshold_high_salary' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'order_id' => 'nullable|integer|exists:dropdowns,id',
            'range_start' => 'nullable|integer|between:0,2147483647',
            'range_end' => 'nullable|integer|between:0,2147483647|gt:range_start',
            'level' => 'nullable|integer|between:0,2147483647',
        ];

        return $rules;
    }

    public function messages()
    {
        return [
            'name.required' => 'Position field is required',
            'name.unique' => 'Position already exists',
            'department_id.required' => 'Department field is required',
            'department_id.exists' => 'Invalid department',
            'sub_department_id.exists' => 'Invalid sub-department',
            'threshold_low_salary.required' => 'Threshold low salary is required',
            'range_start.between' => 'Experience range start is outside the allowed range',
            'range_end.gt' => 'Experience range end must be greater than range start.',
            'range_start.integer' => 'Experience range start must be a number',
            'range_end.integer' => 'Experience range end must be a number.',
            'level' => 'Level cannot be less than 0',
        ];
    }
}
