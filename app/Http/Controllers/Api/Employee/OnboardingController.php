<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\EmployeeRecordRequest;
use App\Http\Requests\Employee\EmployeeRequest;
use App\Http\Requests\Employee\InitialEmployeeCreationRequest;
use App\Http\Requests\Employee\JoiningConfirmationRequest;
use App\Models\Employee;
use App\Services\Employee\OnboardingService;

final class OnboardingController extends ApiController
{
    public function __construct(private readonly OnboardingService $service) {}

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(EmployeeRequest $request)
    {
        $this->service->store($request->validated(), $request->user());

        return response()->json(['success' => true, 'message' => 'Employee added successfully']);
    }

    public function storeInitialData(InitialEmployeeCreationRequest $request)
    {
        $employee = $this->service->storeInitialData($request->validated(), $request->user());

        return response()->json(['employee' => $employee, 'message' => 'Employee added successfully.'], 201);
    }

    public function sendJoiningConfirmationEmail(JoiningConfirmationRequest $request)
    {
        $url = $this->service->sendJoiningConfirmationEmail($request->validated(), $request->user()->id);

        return response()->json(['success' => true, 'message' => 'Onboarding email queued successfully.', 'document_upload_url' => $url]);
    }

    public function resendExpiredLink(EmployeeRecordRequest $request)
    {
        $this->service->resendExpiredLink($request->validated('id'));

        return response()->json(['message' => 'Link sent successfully.']);
    }

    public function resendForRejectedDocuments(EmployeeRecordRequest $request)
    {
        $sent = $this->service->resendForRejectedDocuments($request->validated('id'), $request->user()->id);

        return response()->json(['message' => $sent ? 'Document reupload mail sent successfully.' : 'No rejected documents found.']);
    }

    public function activateEmployee(Employee $employee)
    {
        $this->service->activateEmployee($employee);

        return response()->json(['message' => 'Employee status updated successfully.']);
    }
}
