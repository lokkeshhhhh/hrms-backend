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
        $name = Rule::unique('designations', 'name')->withoutTrashed()->ignore($this->route('designation')?->getKey());

        $rules = [
            'name' => ['required', 'string', 'max:191', $name],
            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id')->withoutTrashed()->where(function (Builder $query) {
                    $query->where('status', 1);
                }),
            ],
            'sub_department_id' => [
                'nullable',
                'integer',
                Rule::exists('sub_departments', 'id')->withoutTrashed()->where(function (Builder $query) {
                    $query->where('status', 1)->where('department_id', $this->integer('department_id'));
                }),
            ],
            'min_ctc' => ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'max_ctc' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'order_id' => 'nullable|integer|exists:dropdowns,id',
            'min_exp' => 'nullable|integer|between:0,2147483647',
            'max_exp' => 'nullable|integer|between:0,2147483647|gt:min_exp',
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
            'min_ctc.required' => 'Minimum CTC is required.',
            'min_exp.between' => 'Minimum experience is outside the allowed range.',
            'max_exp.gt' => 'Maximum experience must be greater than minimum experience.',
            'min_exp.integer' => 'Minimum experience must be expressed in whole years.',
            'max_exp.integer' => 'Maximum experience must be expressed in whole years.',
            'level' => 'Level cannot be less than 0',
        ];
    }
}
