<?php

namespace App\Http\Requests\Employee\Career;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CareerChangeRequest extends FormRequest
{
    public function rules(): array
    {
        $department = (int) $this->input('department_id');

        return [
            'employee_id' => [Rule::excludeIf(! $this->routeIs('employee.career.store')), 'required', 'integer', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'dropdown_id' => ['required', 'integer', Rule::exists('dropdowns', 'id')->where('key', 'career_update_type')],
            'effective_date' => 'required|date',
            'employee_remark' => 'required|string|min:10|max:225',
            'managment_remark' => 'required|string|min:10|max:225',
            'ctc' => 'nullable|numeric|min:0|max:9999999999.99',
            'department_id' => 'nullable|required_with:sub_department_id,designation_id|integer|exists:departments,id',
            'sub_department_id' => ['nullable', 'required_with:department_id,designation_id', 'integer', Rule::exists('sub_departments', 'id')->where('department_id', $department)],
            'designation_id' => ['nullable', 'required_with:department_id,sub_department_id', 'integer', Rule::exists('designations', 'id')->where('department_id', $department)],
        ];
    }
}
