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

        if ($user->can(Permission::EmployeePersonalDetailsUpdate->value)) {
            $employee->makeVisible(['personal_email', 'dob', 'address', 'zip_code']);
        }
        if ($user->can(Permission::EmployeeEmergencyContactsUpdate->value)) {
            $employee->makeVisible(['emergency_contact_name', 'emergency_contact_number', 'emergency_contact_country_code']);
        }
        if ($user->canAny([Permission::EmployeeBankingView->value, Permission::EmployeeBankingUpdate->value])) {
            $employee->makeVisible(['account_number', 'bank_name', 'branch_name', 'ifsc_code', 'upi_id', 'pan', 'gst', 'uan_number', 'esic_number']);
        }
        if ($user->can(Permission::EmployeeSalaryDetailsUpdate->value)) {
            $employee->makeVisible(['basic_salary', 'ctc', 'buyout_amount']);
        }
        if ($employee->doc_link_expiry_date && $user->can(Permission::EmployeeOnboardingInvitationSend->value)) {
            $employee->append('document_upload_url');
        }

        return $employee->toArray();
    }
}
