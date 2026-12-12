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

final class EmployeeDetailsController extends ApiController
{
    public function __construct(private readonly EmployeeDetailsService $service) {}

    public function personalDetails(PersonalDetailRequest $request, Employee $employee)
    {
        $this->service->updatePersonalDetails($employee, $request->validated());

        return response()->json(['message' => 'Personal details updated successfully.']);
    }

    public function emergencyDetails(EmergencyDetailRequest $request, Employee $employee)
    {
        $this->service->updateEmergencyDetails($employee, $request->validated());

        return response()->json(['message' => 'Emergency details updated successfully.']);
    }

    public function addressDetails(AddressDetailRequest $request, Employee $employee)
    {
        $this->service->updateAddressDetails($employee, $request->validated());

        return response()->json(['message' => 'Address details updated successfully.']);
    }

    public function workDetails(WorkDetailRequest $request, Employee $employee)
    {
        $this->service->updateWorkDetails($employee, $request->validated());

        return response()->json(['message' => 'Work details updated successfully.']);
    }

    public function additionalWorkDetails(AdditionalWorkDetailRequest $request, Employee $employee)
    {
        $this->service->updateAdditionalWorkDetails($employee, $request->validated(), $request->user());

        return response()->json(['message' => 'Additional work details updated successfully.']);
    }

    public function bankingDetails(BankingDetailRequest $request, Employee $employee)
    {
        $this->service->updateBankDetails($employee, $request->validated());

        return response()->json(['message' => 'Banking details updated successfully.']);
    }

    public function salaryDetails(SalaryDetailRequest $request, Employee $employee)
    {
        $this->service->updateSalaryDetails($employee, $request->validated());

        return response()->json(['message' => 'Salary details updated successfully.', 'route' => route('employee.index')]);
    }

    public function convertToEmployee(EmployeeRecordRequest $request)
    {
        $this->service->convertToEmployee($request->validated('id'), $request->user());

        return response()->json(['success' => 'Status changed successfully.']);
    }
}
