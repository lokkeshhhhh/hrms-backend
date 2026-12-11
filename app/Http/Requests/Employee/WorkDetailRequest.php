<?php

namespace App\Http\Requests\Employee;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class WorkDetailRequest extends FormRequest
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
            'department_id' => 'required|exists:departments,id',
            'designation_id' => 'required|exists:designations,id',
            'people_manager' => 'nullable|exists:employees,user_id',
            'reporting_manager_id' => 'required|exists:employees,user_id',
            'sub_department_id' => 'required|exists:sub_departments,id',
            'sub_manager_id' => 'nullable|exists:employees,user_id',
        ];
    }

    public function messages()
    {
        return [
            'department_id.required' => 'Please select department',
            'department_id.exists' => 'Department does not exist',
            'designation_id.required' => 'Please select designation',
            'designation_id.exists' => 'Designation does not exist',
            'people_manager.exists' => 'People Manager does not exist',
            'reporting_manager_id.required' => 'Please select Reporting Manager',
            'reporting_manager_id.exists' => 'Reporting Manager does not exist',
            'sub_department_id.required' => 'Please select Sub Department',
            'sub_department_id.exists' => 'Sub Department does not exist',
            'sub_manager_id.exists' => 'Sub Manager does not exist',
        ];
    }
}
