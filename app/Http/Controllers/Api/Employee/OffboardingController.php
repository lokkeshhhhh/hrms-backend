<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\Offboarding\ExtendNoticePeriodRequest;
use App\Http\Requests\Employee\Offboarding\FinishOffboardingRequest;
use App\Http\Requests\Employee\Offboarding\ResignationRequest;
use App\Http\Requests\Employee\Offboarding\RevokeResignationRequest;
use App\Models\Employee;
use App\Services\Employee\OffboardingService;
use App\Support\ApiPayload;

final class OffboardingController extends ApiController
{
    public function __construct(private readonly OffboardingService $service) {}

    public function finishDeboard(FinishOffboardingRequest $request)
    {
        $data = $request->validated();
        $id = $data['id'];
        $metadata = $data['document_metadata'] ?? [];
        unset($data['id'], $data['document_metadata']);

        $this->service->finishDeboard($id, $data, $request->user()->id, $metadata);

        return ApiPayload::send(message: 'Employee deboarded successfully.');
    }

    public function resignationProcess(ResignationRequest $request)
    {
        $this->service->saveResignation($request->validated(), true);

        return ApiPayload::send(message: 'Employee resignation details stored successfully');
    }

    public function updateResignationDetails(ResignationRequest $request)
    {
        $this->service->saveResignation($request->validated(), $request->user()->hasRole('admin'));

        return ApiPayload::send(message: 'Employee resignation details updated successfully.');
    }

    public function revokeResignation(RevokeResignationRequest $request)
    {
        $this->service->revokeResignation($request->validated('employee_id'));

        return ApiPayload::send(message: 'Employee resignation revoked successfully.');
    }

    public function extendNoticePeriod(ExtendNoticePeriodRequest $request, Employee $employee)
    {
        $this->service->extendNoticePeriod($employee, $request->validated());

        return ApiPayload::send(message: 'Notice period extended successfully.');
    }

    public function completeFnf(Employee $employee)
    {
        $this->service->completeFnf($employee);

        return ApiPayload::send(message: 'Employee archived successfully.');
    }

    public function duesData(Employee $employee)
    {
        return ApiPayload::send($this->service->getDuesData($employee));
    }
}
