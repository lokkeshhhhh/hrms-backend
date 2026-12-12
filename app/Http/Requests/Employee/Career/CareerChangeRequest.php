<?php

namespace App\Http\Requests\Employee\Career;

use App\Http\Requests\Employee\EmployeeDetailsRequest;
use App\Support\EmployeeDetails;
use Illuminate\Validation\Rule;

final class CareerChangeRequest extends EmployeeDetailsRequest
{
    public function rules(): array
    {
        $organization = $this->anyFilled(['department_id', 'sub_department_id', 'designation_id'])
            ? EmployeeDetails::organizationRules($this->integer('department_id'), $this->integer('sub_department_id'))
            : array_fill_keys(['department_id', 'sub_department_id', 'designation_id'], 'nullable|integer');

        return $organization + [
            'employee_id' => [Rule::excludeIf(! $this->routeIs('employee.career.store')), 'required', 'integer', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'dropdown_id' => ['required', 'integer', Rule::exists('dropdowns', 'id')->where('key', 'career_update_type')],
            'effective_date' => 'required|date',
            'employee_remark' => 'required|string|min:10|max:225',
            'managment_remark' => 'required|string|min:10|max:225',
            'ctc' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999.99',
        ];
    }
}
