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

    /**
     * Creates a direct-hire candidate and optionally attaches a photo, assigns identity, and provisions the HRMS account.
     */
    public function store(EmployeeRequest $request)
    {
        $employee = $this->service->store($request->validated(), $request->user());

        return ApiPayload::send(['employee' => $employee], 'Employee added successfully.', 201);
    }

    /**
     * Creates a candidate record and applies probation terms when the joining date and employment type are known.
     */
    public function storeInitialData(InitialEmployeeCreationRequest $request)
    {
        $employee = $this->service->storeInitialData($request->validated(), $request->user());

        return ApiPayload::send(['employee' => $employee], 'Employee added successfully.', 201);
    }

    /**
     * Opens a candidate invitation, records requested documents, and queues the upload URL after commit.
     */
    public function sendJoiningConfirmationEmail(JoiningConfirmationRequest $request)
    {
        $url = $this->service->sendJoiningConfirmationEmail($request->validated(), $request->user()->id);

        return ApiPayload::send(['document_upload_url' => $url], 'Onboarding email queued successfully.');
    }

    /**
     * Rotates the candidate upload link and queues it to the saved personal email.
     */
    public function resendExpiredLink(EmployeeRecordRequest $request)
    {
        $this->service->resendExpiredLink($request->validated('id'));

        return ApiPayload::send(message: 'Link sent successfully.');
    }

    /**
     * Sends a replacement invitation for rejected files and adds the request to their audit history.
     */
    public function resendForRejectedDocuments(EmployeeRecordRequest $request)
    {
        $sent = $this->service->resendForRejectedDocuments($request->validated('id'), $request->user()->id);

        return ApiPayload::send(message: $sent ? 'Document reupload mail sent successfully.' : 'No rejected documents found.');
    }

    /**
     * Checks activation readiness, starts active employment or probation, and initializes employment entitlements.
     */
    public function activateEmployee(Request $request, Employee $employee)
    {
        $this->service->activateEmployee($employee, $request->user());

        return ApiPayload::send(message: 'Employee status updated successfully.');
    }
}
