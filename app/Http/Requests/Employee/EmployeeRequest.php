<?php

namespace App\Http\Requests\Employee;

use App\Enums\Employee\EmployeeStatus;
use App\Support\EmployeeDetails;
use Illuminate\Validation\Rule;

final class EmployeeRequest extends EmployeeDetailsRequest
{
    public function rules(): array
    {
        return $this->emergencyContactRules(false) + EmployeeDetails::organizationRules($this->integer('department_id'), $this->integer('sub_department_id')) + [
            'employee_id' => 'required|string|max:191|unique:employees,employee_id',
            'email_address' => 'required|email|max:191|unique:users,email',
            'password' => 'required|string|min:8|max:72',
            'fname' => 'required|string|max:191',
            'mname' => 'nullable|string|max:191',
            'lname' => 'required|string|max:191',
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->withoutTrashed()->where('guard_name', 'web')],
            'joining_date' => 'required|date',
            'is_probation' => 'sometimes|boolean',
            'probation_period' => 'required_if:is_probation,1|nullable|integer|between:0,32767',
            'pri_country_code' => 'required|integer|between:1,99999',
            'pri_phone_number' => 'required|digits_between:10,20',
            'sec_country_code' => 'nullable|required_with:sec_phone_number|integer|between:1,99999',
            'sec_phone_number' => 'nullable|required_with:sec_country_code|digits_between:5,20',
            'reporting_manager_id' => ['nullable', 'integer', Rule::exists('employees', 'user_id')->whereNull('deleted_at')],
            'sub_manager_id' => ['nullable', 'integer', Rule::exists('employees', 'user_id')->whereNull('deleted_at')],
            'people_manager' => ['nullable', 'integer', Rule::exists('employees', 'user_id')->whereNull('deleted_at')],
            'pri_hq_id' => ['nullable', 'integer', Rule::exists('headquarters', 'id')->withoutTrashed()],
            'sec_hq_id' => ['nullable', 'integer', 'different:pri_hq_id', Rule::exists('headquarters', 'id')->withoutTrashed()],
            'blood_group' => 'nullable|string|max:191',
            'address_line_one' => 'required|string|max:5000',
            'address_line_two' => 'nullable|string|max:5000',
            'address_line_three' => 'nullable|string|max:5000',
            'city' => 'required|string|max:191',
            'state' => 'required|string|max:191',
            'country' => 'required|string|max:191',
            'zip_code' => 'required|string|max:191',
            'pan' => ['required', 'string', 'max:191', Rule::unique('employees', 'pan')->where('status', EmployeeStatus::Active->value)],
            'dob' => 'required|date|before:today',
            'gender' => 'nullable|string|max:191',
            'ctc' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999.99',
            'status' => ['sometimes', 'required', Rule::enum(EmployeeStatus::class)->only([EmployeeStatus::Active, EmployeeStatus::Inactive])],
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
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if (! $this->has('ctc') && is_numeric($this->input('basic_salary'))) {
            $this->merge(['ctc' => $this->input('basic_salary') * 12]);
        }

        $email = $this->input('email_address');
        if (is_string($email) && $email !== '') {
            $this->merge(['email_address' => strtolower(explode('@', $email, 2)[0]).'@lancersglobal.co.in']);
        }
        if (is_string($id = $this->input('employee_id'))) {
            $this->merge(['employee_id' => strtoupper($id)]);
        }
    }
}
