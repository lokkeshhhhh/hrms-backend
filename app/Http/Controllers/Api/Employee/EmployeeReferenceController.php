<?php

namespace App\Http\Controllers\Api\Employee;

use App\Enums\Employee\ReferenceStatus;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\Reference\AddReferenceRequest;
use App\Http\Requests\Employee\Reference\EmployeeReferencesRequest;
use App\Http\Requests\Employee\Reference\VerifyReferenceRequest;
use App\Models\Employee;
use App\Services\Employee\ReferenceService;
use App\Support\ApiPagination;
use App\Support\ApiPayload;

final class EmployeeReferenceController extends ApiController
{
    public function __construct(private readonly ReferenceService $service) {}

    public function references(EmployeeReferencesRequest $request)
    {
        $employee = Employee::findOrFail($request->validated('employee_id'));

        return ApiPayload::paginated($this->service->list($employee, ApiPagination::fromRequest($request)));
    }

    public function updateReferenceVerification(VerifyReferenceRequest $request)
    {
        $this->service->verify($request->validated('id'), ReferenceStatus::from($request->validated('status')));

        return ApiPayload::send(message: 'Reference verification status updated successfully.');
    }

    public function hrReferenceAdd(AddReferenceRequest $request, Employee $employee)
    {
        $this->service->add($employee, $request->validated());

        return ApiPayload::send(message: 'Reference added successfully.');
    }
}
