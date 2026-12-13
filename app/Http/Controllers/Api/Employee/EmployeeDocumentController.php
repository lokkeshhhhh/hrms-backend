<?php

namespace App\Http\Controllers\Api\Employee;

use App\Enums\Employee\DocumentStatus;
use App\Enums\Permission;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\Document\AdditionalDocumentRequest;
use App\Http\Requests\Employee\Document\DocumentRecordRequest;
use App\Http\Requests\Employee\Document\DocumentTypeStatusRequest;
use App\Http\Requests\Employee\Document\OnboardingSubmissionRequest;
use App\Http\Requests\Employee\Document\ReplaceDocumentRequest;
use App\Http\Requests\Employee\Document\UploadedDocumentsRequest;
use App\Http\Requests\Employee\Document\VerifyDocumentRequest;
use App\Http\Requests\Employee\EmployeeDocumentTypeRequest;
use App\Models\EmployeeDocument;
use App\Models\EmployeeDocumentType;
use App\Services\Employee\DocumentService;
use App\Support\ApiPagination;
use App\Support\ApiPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class EmployeeDocumentController extends ApiController
{
    public function __construct(private readonly DocumentService $service) {}

    public function documentTypes(Request $request)
    {
        $data = $request->validate(['available_for_employee' => 'sometimes|required|integer|min:1']);
        $employeeId = $data['available_for_employee'] ?? null;
        abort_if($employeeId !== null && ! $request->user()->can(Permission::EmployeeDocumentsView->value), 403);

        return ApiPayload::paginated($this->service->documentTypes(ApiPagination::fromRequest($request), $employeeId));
    }

    public function storeDocumentType(EmployeeDocumentTypeRequest $request)
    {
        $documentType = $this->service->createType($request->validated());

        return ApiPayload::send(['employee_document_type' => $documentType], 'Document type added successfully.', 201);
    }

    public function updateDocumentType(EmployeeDocumentTypeRequest $request, EmployeeDocumentType $employeeDocumentType)
    {
        $this->service->updateType($employeeDocumentType, $request->validated());

        return ApiPayload::send(message: 'Record updated successfully.');
    }

    public function toggleDocumentTypeStatus(DocumentTypeStatusRequest $request, EmployeeDocumentType $employeeDocumentType)
    {
        $this->service->setTypeStatus($employeeDocumentType, (bool) $request->validated('status'));

        return ApiPayload::send(message: 'Status updated successfully.');
    }

    public function download(EmployeeDocument $employeeDocument): StreamedResponse
    {
        return $this->service->download($employeeDocument);
    }

    public function downloadLink(EmployeeDocument $employeeDocument, Request $request)
    {
        $expires = now()->addMinutes(5);
        $path = URL::temporarySignedRoute('employee.documents.temporary-download', $expires,
            ['employeeDocument' => $employeeDocument->uuid, 'viewer' => $request->user()->uuid], absolute: false);

        return ApiPayload::send(['path' => $path, 'expires_at' => $expires->toISOString()]);
    }

    public function temporaryDownload(EmployeeDocument $employeeDocument, Request $request): StreamedResponse
    {
        abort_unless($request->query('viewer') === $request->user()->uuid, 403);

        return $this->download($employeeDocument);
    }

    public function uploadDocumentsReferences(string $hashedID)
    {
        return $this->respond($this->service->uploadDocumentsReferences($hashedID));
    }

    public function storeDocumentsAndReferences(OnboardingSubmissionRequest $request)
    {
        $data = $request->validated();
        $this->service->storeDocumentsAndReferences($data['id'], $data);

        return ApiPayload::send(message: 'Your form submission was successful, the documents have been uploaded.');
    }

    public function fetchEmployeeDocumentRemarks(DocumentRecordRequest $request)
    {
        return ApiPayload::paginated($this->service->remarks($request->validated('id'), ApiPagination::fromRequest($request)));
    }

    public function uploadedDocuments(UploadedDocumentsRequest $request)
    {
        return ApiPayload::paginated($this->service->uploadedDocuments(
            $request->validated('employee_id'),
            $request->user()->can(Permission::EmployeeDocumentsDownload->value),
            ApiPagination::fromRequest($request),
        ));
    }

    public function submissions(Request $request, int $documentRequest)
    {
        return ApiPayload::paginated($this->service->submissions(
            $documentRequest,
            $request->user()->can(Permission::EmployeeDocumentsDownload->value),
            ApiPagination::fromRequest($request),
        ));
    }

    public function toggleDocVerificationStatus(VerifyDocumentRequest $request)
    {
        $data = $request->validated();
        $this->service->verify(
            $data['id'],
            DocumentStatus::from($data['status']),
            $data['remarks'] ?? null,
            $request->user()->id,
            $request->integer('submission_id') ?: null,
        );

        return response()->noContent();
    }

    public function hrDocumentUpload(ReplaceDocumentRequest $request)
    {
        $this->service->replace($request->validated('id'), $request->validated(), $request->user()->id);

        return ApiPayload::send(message: 'Document uploaded successfully.');
    }

    public function hrAdditionalDocumentUpload(AdditionalDocumentRequest $request)
    {
        $this->service->add($request->validated(), $request->user()->id);

        return ApiPayload::send(message: 'Document uploaded successfully.');
    }

    public function markDocumentAsReceived(DocumentRecordRequest $request)
    {
        $this->service->markDocumentAsReceived($request->validated('id'), $request->user()->id, $request->integer('submission_id') ?: null);

        return ApiPayload::send(message: 'Document marked as received successfully.');
    }

    public function removeDocumentRecord(DocumentRecordRequest $request)
    {
        $this->service->remove($request->validated('id'), $request->user()->id, $request->integer('submission_id') ?: null);

        return ApiPayload::send(message: 'Record removed successfully.');
    }
}
