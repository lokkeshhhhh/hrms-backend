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

    /**
     * Pages the employee's references and attaches their identity and formatted timestamps for HR review.
     */
    public function references(EmployeeReferencesRequest $request)
    {
        $employee = Employee::findOrFail($request->validated('employee_id'));

        return ApiPayload::paginated($this->service->list($employee, ApiPagination::fromRequest($request)));
    }

    /**
     * Finds a reference by UUID and records the first verification decision under the employee lock.
     */
    public function updateReferenceVerification(VerifyReferenceRequest $request)
    {
        $this->service->verify($request->validated('id'), ReferenceStatus::from($request->validated('status')));

        return ApiPayload::send(message: 'Reference verification status updated successfully.');
    }

    /**
     * Adds one HR-supplied reference while holding the employee lock to preserve concurrent changes.
     */
    public function hrReferenceAdd(AddReferenceRequest $request, Employee $employee)
    {
        $this->service->add($employee, $request->validated());

        return ApiPayload::send(message: 'Reference added successfully.');
    }
}
