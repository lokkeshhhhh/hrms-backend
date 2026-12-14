<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\AdditionalWorkDetailRequest;
use App\Http\Requests\Employee\AddressDetailRequest;
use App\Http\Requests\Employee\BankingDetailRequest;
use App\Http\Requests\Employee\EmergencyDetailRequest;
use App\Http\Requests\Employee\EmployeeRecordRequest;
use App\Http\Requests\Employee\PersonalDetailRequest;
use App\Http\Requests\Employee\SalaryDetailRequest;
use App\Http\Requests\Employee\WorkDetailRequest;
use App\Models\Employee;
use App\Services\Employee\EmployeeDetailsService;
use App\Support\ApiPayload;

final class EmployeeDetailsController extends ApiController
{
    public function __construct(private readonly EmployeeDetailsService $service) {}

    /**
     * Saves the employee's personal and contact details and keeps their linked user name and invitation state in sync.
     */
    public function personalDetails(PersonalDetailRequest $request, Employee $employee)
    {
        $this->service->updatePersonalDetails($employee, $request->validated());

        return ApiPayload::send(message: 'Personal details updated successfully.');
    }

    /**
     * Saves the validated emergency contacts for the employee.
     */
    public function emergencyDetails(EmergencyDetailRequest $request, Employee $employee)
    {
        $this->service->updateEmergencyDetails($employee, $request->validated());

        return ApiPayload::send(message: 'Emergency details updated successfully.');
    }

    /**
     * Saves the employee's postal address and clears omitted optional address lines.
     */
    public function addressDetails(AddressDetailRequest $request, Employee $employee)
    {
        $this->service->updateAddressDetails($employee, $request->validated());

        return ApiPayload::send(message: 'Address details updated successfully.');
    }

    /**
     * Updates the department, team, designation, and manager assignments for the employee.
     */
    public function workDetails(WorkDetailRequest $request, Employee $employee)
    {
        $this->service->updateWorkDetails($employee, $request->validated());

        return ApiPayload::send(message: 'Work details updated successfully.');
    }

    /**
     * Applies employment terms and office assignments while checking office capacity and protecting active probation.
     */
    public function additionalWorkDetails(AdditionalWorkDetailRequest $request, Employee $employee)
    {
        $this->service->updateAdditionalWorkDetails($employee, $request->validated());

        return ApiPayload::send(message: 'Additional work details updated successfully.');
    }

    /**
     * Updates employee banking and statutory identifiers and clears omitted banking fields covered by the update.
     */
    public function bankingDetails(BankingDetailRequest $request, Employee $employee)
    {
        $this->service->updateBankDetails($employee, $request->validated());

        return ApiPayload::send(message: 'Banking details updated successfully.');
    }

    /**
     * Stores the employee's annual cost to company for use by HR and salary workflows.
     */
    public function salaryDetails(SalaryDetailRequest $request, Employee $employee)
    {
        $this->service->updateSalaryDetails($employee, $request->validated());

        return ApiPayload::send(['route' => route('employee.index')], 'Salary details updated successfully.');
    }

    /**
     * Changes the employee's employment type to full-time.
     */
    public function convertToEmployee(EmployeeRecordRequest $request)
    {
        $this->service->convertToEmployee($request->validated('id'));

        return ApiPayload::send(message: 'Status changed successfully.');
    }
}
