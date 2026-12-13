<?php

namespace App\Http\Resources;

use App\Enums\Permission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $employee = clone $this->resource;
        $user = $request->user();
        $employee->loadMissing('user:id,status');

        if ($user->can(Permission::EmployeePersonalDetailsUpdate->value)) {
            $employee->makeVisible(['contact_details', 'personal_email', 'dob', 'address', 'address_line_one', 'address_line_two', 'address_line_three', 'zip_code', 'marital_status', 'nationality']);
        }
        if ($user->can(Permission::EmployeeEmergencyContactsUpdate->value)) {
            $employee->makeVisible(['blood_group', 'emergency_contact_details', 'emergency_contact_name', 'emergency_contact_number', 'emergency_contact_country_code', 'emergency_contact_relation']);
        }
        if ($user->canAny([Permission::EmployeeBankingView->value, Permission::EmployeeBankingUpdate->value])) {
            $employee->makeVisible(['bank_details', 'account_holder_name', 'account_number', 'bank_name', 'branch_name', 'ifsc_code', 'upi_id', 'pan', 'gst', 'pan_number', 'gst_number', 'uan_number', 'esic_number']);
        }
        if ($user->can(Permission::EmployeeSalaryDetailsUpdate->value)) {
            $employee->makeVisible(['basic_salary', 'ctc', 'buyout_amount']);
        }
        if ($user->canAny([Permission::EmployeeResignationCreate->value, Permission::EmployeeResignationUpdate->value, Permission::EmployeeDuesView->value])) {
            $employee->makeVisible('separation_reason');
        }
        if ($user->can(Permission::EmployeeOnboardingInvitationSend->value)) {
            $employee->makeVisible('document_details');
            if ($employee->doc_link_expiry_date) {
                $employee->append('document_upload_url');
            }
        }

        $result = $employee->append('status_label')->makeHidden('user')->toArray();
        $result['profile_photo_url'] = ($employee->profile_file_id !== null || $employee->profile_image !== null)
            ? route('employee.profile.photo', $employee) : null;
        $payroll = [];
        if ($user->canAny([Permission::EmployeeBankingView->value, Permission::EmployeeBankingUpdate->value])) {
            $payroll += ['uan_number' => $employee->uan_number, 'esic_number' => $employee->esic_number];
        }
        if ($user->can(Permission::EmployeeSalaryDetailsUpdate->value)) {
            $result['ctc'] = $employee->ctc === null ? null : (float) $employee->ctc;
            $payroll['ctc'] = $result['ctc'];
            $result['basic_salary'] = $employee->basic_salary;
        }
        if ($payroll !== []) {
            $result['payroll_details'] = $payroll;
        }
        if ($user->can(Permission::EmployeePersonalDetailsUpdate->value)) {
            $result['age'] = $employee->age;
        }

        return $result;
    }
}
