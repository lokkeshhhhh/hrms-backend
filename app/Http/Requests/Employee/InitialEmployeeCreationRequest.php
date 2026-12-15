<?php

namespace App\Http\Requests\Employee;

use App\Support\EmployeeDetails;

class InitialEmployeeCreationRequest extends EmployeeDetailsRequest
{
    public function rules(): array
    {
        return $this->phoneRules() + $this->personalInformationRules() + $this->employmentRules()
            + EmployeeDetails::organizationRules($this->integer('department_id'), $this->integer('sub_department_id'), 'sometimes') + [
                'leave_policy_id' => ['sometimes', 'integer', 'exists:leave_policies,id'],
                'fname' => 'required|string|max:191',
                'mname' => 'nullable|string|max:191',
                'lname' => 'required|string|max:191',
                'personal_email' => 'required|email|max:191',
                'dob' => 'sometimes|nullable|date|before:today',
                'joining_date' => 'sometimes|required|date',
                'is_probation' => $this->probationFlagRules(),
                'probation_period_days' => 'sometimes|required|integer|between:0,32767',
                'appointment_date' => 'sometimes|nullable|date',
                'confirmation_date' => 'prohibited',
                'ctc' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999.99',
            ];
    }

    public function after(): array
    {
        return [function ($validator): void {
            if ($this->anyFilled(['sub_department_id', 'designation_id']) && ! $this->filled('department_id')) {
                $validator->errors()->add('department_id', 'Provide the parent department.');
            }
        }];
    }
}
