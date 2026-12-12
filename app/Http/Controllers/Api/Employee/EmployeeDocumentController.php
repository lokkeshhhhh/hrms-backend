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
use Symfony\Component\HttpFoundation\StreamedResponse;

final class EmployeeDocumentController extends ApiController
{
    public function __construct(private readonly DocumentService $service) {}

    public function documentTypes()
    {
        return $this->respond(['employeeDocumentTypes' => $this->service->documentTypes()]);
    }

    public function storeDocumentType(EmployeeDocumentTypeRequest $request)
    {
        $documentType = $this->service->createType($request->validated());

        return response()->json(['employee_document_type' => $documentType, 'message' => 'Document type added successfully.'], 201);
    }

    public function updateDocumentType(EmployeeDocumentTypeRequest $request, EmployeeDocumentType $employeeDocumentType)
    {
        $this->service->updateType($employeeDocumentType, $request->validated());

        return response()->json(['message' => 'Record updated successfully.']);
    }

    public function toggleDocumentTypeStatus(DocumentTypeStatusRequest $request, EmployeeDocumentType $employeeDocumentType)
    {
        $this->service->setTypeStatus($employeeDocumentType, (bool) $request->validated('status'));

        return response()->json(['message' => 'Status updated successfully.']);
    }

    public function download(EmployeeDocument $employeeDocument): StreamedResponse
    {
        return $this->service->download($employeeDocument);
    }

    public function uploadDocumentsReferences(string $hashedID)
    {
        return $this->respond($this->service->uploadDocumentsReferences($hashedID));
    }

    public function storeDocumentsAndReferences(OnboardingSubmissionRequest $request)
    {
        $data = $request->validated();
        $this->service->storeDocumentsAndReferences($data['id'], $data);

        return response()->json(['message' => 'Your form submission was successful, the documents have been uploaded.', 'success' => true]);
    }

    public function fetchEmployeeDocumentRemarks(DocumentRecordRequest $request)
    {
        return response()->json(['data' => $this->service->remarks($request->validated('id'))]);
    }

    public function uploadedDocuments(UploadedDocumentsRequest $request)
    {
        return $this->respond($this->service->uploadedDocuments(
            $request->validated('employee_id'),
            $request->user()->can(Permission::EmployeeDocumentsDownload->value),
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

        return response()->json(['message' => 'Document uploaded successfully.']);
    }

    public function hrAdditionalDocumentUpload(AdditionalDocumentRequest $request)
    {
        $this->service->add($request->validated(), $request->user()->id);

        return response()->json(['message' => 'Document uploaded successfully.']);
    }

    public function markDocumentAsReceived(DocumentRecordRequest $request)
    {
        $this->service->markDocumentAsReceived($request->validated('id'), $request->user()->id, $request->integer('submission_id') ?: null);

        return response()->json(['message' => 'Document marked as received successfully.']);
    }

    public function removeDocumentRecord(DocumentRecordRequest $request)
    {
        $this->service->remove($request->validated('id'), $request->user()->id, $request->integer('submission_id') ?: null);

        return response()->json(['message' => 'Record removed successfully.']);
    }
}
