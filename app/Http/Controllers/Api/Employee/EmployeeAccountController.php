<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\EmployeeEmailAddressRequest;
use App\Models\Employee;
use App\Services\Employee\EmployeeAccountService;
use App\Support\ApiPayload;
use Illuminate\Http\Request;

final class EmployeeAccountController extends ApiController
{
    public function __construct(private readonly EmployeeAccountService $service) {}

    public function generateEmailAddress(EmployeeEmailAddressRequest $request)
    {
        $data = $request->validated();
        $email = $this->service->generateUniqueEmailAddress($data['dob'], $data['fname'], $data['lname']);

        return ApiPayload::send(['generatedEmailAddress' => $email]);
    }

    public function toggleStatus(Request $request, Employee $employee)
    {
        return $this->respond($this->service->toggleStatus($employee, $request->user()));
    }

    public function createNewUser(Request $request, Employee $employee)
    {
        return $this->respond($this->service->createNewUser($employee, $request->user()));
    }

    public function createMailAccount(Employee $employee)
    {
        return $this->respond($this->service->createEmail($employee));
    }
}
