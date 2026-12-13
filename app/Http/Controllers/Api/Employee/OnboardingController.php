<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\EmployeeRecordRequest;
use App\Http\Requests\Employee\EmployeeRequest;
use App\Http\Requests\Employee\InitialEmployeeCreationRequest;
use App\Http\Requests\Employee\JoiningConfirmationRequest;
use App\Models\Employee;
use App\Services\Employee\OnboardingService;
use App\Support\ApiPayload;
use Illuminate\Http\Request;

final class OnboardingController extends ApiController
{
    public function __construct(private readonly OnboardingService $service) {}

    public function store(EmployeeRequest $request)
    {
        $employee = $this->service->store($request->validated(), $request->user());

        return ApiPayload::send(['employee' => $employee], 'Employee added successfully.', 201);
    }

    public function storeInitialData(InitialEmployeeCreationRequest $request)
    {
        $employee = $this->service->storeInitialData($request->validated());

        return ApiPayload::send(['employee' => $employee], 'Employee added successfully.', 201);
    }

    public function sendJoiningConfirmationEmail(JoiningConfirmationRequest $request)
    {
        $url = $this->service->sendJoiningConfirmationEmail($request->validated(), $request->user()->id);

        return ApiPayload::send(['document_upload_url' => $url], 'Onboarding email queued successfully.');
    }

    public function resendExpiredLink(EmployeeRecordRequest $request)
    {
        $this->service->resendExpiredLink($request->validated('id'));

        return ApiPayload::send(message: 'Link sent successfully.');
    }

    public function resendForRejectedDocuments(EmployeeRecordRequest $request)
    {
        $sent = $this->service->resendForRejectedDocuments($request->validated('id'), $request->user()->id);

        return ApiPayload::send(message: $sent ? 'Document reupload mail sent successfully.' : 'No rejected documents found.');
    }

    public function activateEmployee(Request $request, Employee $employee)
    {
        $this->service->activateEmployee($employee, $request->user());

        return ApiPayload::send(message: 'Employee status updated successfully.');
    }
}
