<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\Offboarding\ExtendNoticePeriodRequest;
use App\Http\Requests\Employee\Offboarding\FinishOffboardingRequest;
use App\Http\Requests\Employee\Offboarding\ResignationRequest;
use App\Http\Requests\Employee\Offboarding\RevokeResignationRequest;
use App\Models\Employee;
use App\Services\Employee\OffboardingService;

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

        return response()->json(['message' => 'Employee deboarded successfully successfully.']);
    }

    public function resignationProcess(ResignationRequest $request)
    {
        $this->service->saveResignation($request->validated(), true);

        return response()->json(['success' => 'Employee resignation details stored successfully']);
    }

    public function updateResignationDetails(ResignationRequest $request)
    {
        $this->service->saveResignation($request->validated(), $request->user()->hasRole('admin'));

        return response()->json(['success' => 'Employee resignation details updated successfully.']);
    }

    public function revokeResignation(RevokeResignationRequest $request)
    {
        $this->service->revokeResignation($request->validated('employee_id'));

        return response()->json(['success' => 'Employee resignation revoked successfully.']);
    }

    public function extendNoticePeriod(ExtendNoticePeriodRequest $request, Employee $employee)
    {
        $this->service->extendNoticePeriod($employee, $request->validated());

        return response()->json(['message' => 'Notice period extended successfully.']);
    }

    public function completeFnf(Employee $employee)
    {
        $this->service->completeFnf($employee);

        return response()->json(['message' => 'Employee archived successfully.']);
    }

    public function duesData(Employee $employee)
    {
        return response()->json($this->service->getDuesData($employee));
    }
}
