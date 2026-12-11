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
        $name = Rule::unique('designations', 'name');
        if ($this->route('id') !== null) {
            $name->ignore((int) $this->route('id'));
        }

        $rules = [
            'name' => ['required', 'string', 'max:191', $name],
            'department_id' => [
                'required',
                Rule::exists('departments', 'id')->where(function (Builder $query) {
                    $query->where('status', 1);
                }),
            ],
            'sub_department_id' => [
                'nullable',
                Rule::exists('sub_departments', 'id')->where(function (Builder $query) {
                    $query->where('status', 1)->where('department_id', $this->department_id);
                }),
            ],
            'threshold_low_salary' => 'required',
            'order_id' => 'nullable|exists:dropdowns,id',
            'range_start' => 'nullable|numeric|min:0',
            'range_end' => 'nullable|numeric|gt:range_start',
            'level' => 'nullable|min:0',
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
            'range_start.min' => 'Experience range start cannot be less than 0',
            'range_end.gt' => 'Experience range end must be greater than range start.',
            'range_start.numeric' => 'Experience range start must be a number',
            'range_end.numeric' => 'Experience range end must be a number.',
            'level' => 'Level cannot be less than 0',
        ];
    }
}
