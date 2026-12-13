<?php

namespace App\Http\Requests\Employee;

use App\Enums\Employee\EmployeeStatus;
use App\Support\EmployeeDetails;
use App\Support\PostalAddress;
use Illuminate\Validation\Rule;

final class EmployeeRequest extends EmployeeDetailsRequest
{
    public function rules(): array
    {
        return $this->phoneRules() + $this->personalInformationRules() + $this->employmentRules()
            + PostalAddress::rules() + $this->emergencyContactRules(false) + EmployeeDetails::organizationRules($this->integer('department_id'), $this->integer('sub_department_id')) + [
                'employee_code' => 'required|string|max:191|unique:employees,employee_code',
                'work_email' => 'required|email|max:191|unique:users,email',
                'password' => 'required|string|min:8|max:72',
                'fname' => 'required|string|max:191',
                'mname' => 'nullable|string|max:191',
                'lname' => 'required|string|max:191',
                'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->withoutTrashed()->where('guard_name', 'web')],
                'joining_date' => 'required|date',
                'is_probation' => 'sometimes|boolean',
                'probation_period_days' => 'required_if:is_probation,1|nullable|integer|between:0,32767',
                'reporting_manager_id' => ['nullable', 'integer', Rule::exists('employees', 'user_id')->whereNull('deleted_at')],
                'sub_manager_id' => ['nullable', 'integer', Rule::exists('employees', 'user_id')->whereNull('deleted_at')],
                'people_manager' => ['nullable', 'integer', Rule::exists('employees', 'user_id')->whereNull('deleted_at')],
                'primary_hq_id' => ['nullable', 'integer', Rule::exists('headquarters', 'id')->withoutTrashed()],
                'secondary_hq_id' => ['nullable', 'integer', 'different:primary_hq_id', Rule::exists('headquarters', 'id')->withoutTrashed()],
                'pan_number' => ['required', 'string', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/i', Rule::unique('employees', 'pan_number')->where('status', EmployeeStatus::Active->value)],
                'gst_number' => 'nullable|string|max:15',
                'dob' => 'required|date|before:today',
                'gender' => 'nullable|string|max:191',
                'ctc' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999.99',
                'status' => ['sometimes', 'required', Rule::enum(EmployeeStatus::class)->only([EmployeeStatus::Active, EmployeeStatus::Inactive])],
                'account_holder_name' => 'nullable|string|max:191',
                'bank_name' => 'nullable|string|max:191',
                'branch_name' => 'nullable|string|max:191',
                'account_number' => 'nullable|digits_between:1,34',
                'ifsc_code' => 'nullable|string|max:191',
                'upi_id' => 'nullable|string|max:191',
                'uan_number' => 'nullable|string|digits:12',
                'esic_number' => 'nullable|string|digits:17',
                'received_documents' => 'nullable|array|list|max:50',
                'received_documents.*' => 'required|string|max:191',
                'is_hidden' => 'sometimes|boolean',
                'is_wfh' => 'sometimes|boolean',
                'personal_email' => 'nullable|email|max:191',
                'profile_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if (! $this->has('ctc') && is_numeric($this->input('basic_salary'))) {
            $this->merge(['ctc' => $this->input('basic_salary') * 12]);
        }

        $email = $this->input('work_email');
        if (is_string($email) && $email !== '') {
            $this->merge(['work_email' => strtolower(explode('@', $email, 2)[0]).'@lancersglobal.co.in']);
        }
        if (is_string($id = $this->input('employee_code'))) {
            $this->merge(['employee_code' => strtoupper($id)]);
        }
    }
}
