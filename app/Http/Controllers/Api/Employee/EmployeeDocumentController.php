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

    /**
     * Lists document types and can limit the results to active types that have yet to be requested for an employee.
     */
    public function documentTypes(Request $request)
    {
        $data = $request->validate(['available_for_employee' => 'sometimes|required|integer|min:1']);
        $employeeId = $data['available_for_employee'] ?? null;
        abort_if($employeeId !== null && ! $request->user()->can(Permission::EmployeeDocumentsView->value), 403);

        return ApiPayload::paginated($this->service->documentTypes(ApiPagination::fromRequest($request), $employeeId));
    }

    /**
     * Creates a document policy and issues a stable type code when the caller omits it.
     */
    public function storeDocumentType(EmployeeDocumentTypeRequest $request)
    {
        $documentType = $this->service->createType($request->validated());

        return ApiPayload::send(['employee_document_type' => $documentType], 'Document type added successfully.', 201);
    }

    /**
     * Saves document policy and fulfills requests waiting only for physical receipt if that requirement is removed.
     */
    public function updateDocumentType(EmployeeDocumentTypeRequest $request, EmployeeDocumentType $employeeDocumentType)
    {
        $this->service->updateType($employeeDocumentType, $request->validated());

        return ApiPayload::send(message: 'Record updated successfully.');
    }

    /**
     * Controls whether HR can use this type for new document requests.
     */
    public function toggleDocumentTypeStatus(DocumentTypeStatusRequest $request, EmployeeDocumentType $employeeDocumentType)
    {
        $this->service->setTypeStatus($employeeDocumentType, (bool) $request->validated('status'));

        return ApiPayload::send(message: 'Status updated successfully.');
    }

    /**
     * Streams a managed or legacy document file and records employee document access.
     */
    public function download(EmployeeDocument $employeeDocument): StreamedResponse
    {
        return $this->service->download($employeeDocument);
    }

    /**
     * Issues a five-minute signed download link bound to the current user and document.
     */
    public function downloadLink(EmployeeDocument $employeeDocument, Request $request)
    {
        $expires = now()->addMinutes(5);
        $path = URL::temporarySignedRoute('employee.documents.temporary-download', $expires,
            ['employeeDocument' => $employeeDocument->uuid, 'viewer' => $request->user()->uuid], absolute: false);

        return ApiPayload::send(['path' => $path, 'expires_at' => $expires->toISOString()]);
    }

    /**
     * Checks the viewer encoded in the signed URL before serving the employee document.
     */
    public function temporaryDownload(EmployeeDocument $employeeDocument, Request $request): StreamedResponse
    {
        abort_unless($request->query('viewer') === $request->user()->uuid, 403);

        return $this->download($employeeDocument);
    }

    /**
     * Builds the candidate upload form from requests awaiting a file or replacement and returns the available phone codes and reference count.
     */
    public function uploadDocumentsReferences(string $hashedID)
    {
        return $this->respond($this->service->uploadDocumentsReferences($hashedID));
    }

    /**
     * Rechecks the invitation and locked document policies, saves the candidate submission, and closes the link for review.
     */
    public function storeDocumentsAndReferences(OnboardingSubmissionRequest $request)
    {
        $data = $request->validated();
        $this->service->storeDocumentsAndReferences($data['id'], $data);

        return ApiPayload::send(message: 'Your form submission was successful, the documents have been uploaded.');
    }

    /**
     * Combines request and submission remarks into a paginated timeline with reviewer identities.
     */
    public function fetchEmployeeDocumentRemarks(DocumentRecordRequest $request)
    {
        return ApiPayload::paginated($this->service->remarks($request->validated('id'), ApiPagination::fromRequest($request)));
    }

    /**
     * Lists employee document requests with submission counts and the latest visible submission.
     */
    public function uploadedDocuments(UploadedDocumentsRequest $request)
    {
        return ApiPayload::paginated($this->service->uploadedDocuments(
            $request->validated('employee_id'),
            $request->user()->can(Permission::EmployeeDocumentsDownload->value),
            ApiPagination::fromRequest($request),
        ));
    }

    /**
     * Lists all available submissions for one document request from newest to oldest.
     */
    public function submissions(Request $request, int $documentRequest)
    {
        return ApiPayload::paginated($this->service->submissions(
            $documentRequest,
            $request->user()->can(Permission::EmployeeDocumentsDownload->value),
            ApiPagination::fromRequest($request),
        ));
    }

    /**
     * Records the decision on the latest submission and updates the parent request's fulfillment state.
     */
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

    /**
     * Stores another submission for an existing request and checks that the caller still has the expected version.
     */
    public function hrDocumentUpload(ReplaceDocumentRequest $request)
    {
        $this->service->replace($request->validated('id'), $request->validated(), $request->user()->id);

        return ApiPayload::send(message: 'Document uploaded successfully.');
    }

    /**
     * Lets HR request and submit an additional employee document in the same operation.
     */
    public function hrAdditionalDocumentUpload(AdditionalDocumentRequest $request)
    {
        $this->service->add($request->validated(), $request->user()->id);

        return ApiPayload::send(message: 'Document uploaded successfully.');
    }

    /**
     * Records who received the physical copy and fulfills the request when the other checks are met.
     */
    public function markDocumentAsReceived(DocumentRecordRequest $request)
    {
        $this->service->markDocumentAsReceived($request->validated('id'), $request->user()->id, $request->integer('submission_id') ?: null);

        return ApiPayload::send(message: 'Document marked as received successfully.');
    }

    /**
     * Soft-deletes the document request and its submissions after recording who removed it.
     */
    public function removeDocumentRecord(DocumentRecordRequest $request)
    {
        $this->service->remove($request->validated('id'), $request->user()->id, $request->integer('submission_id') ?: null);

        return ApiPayload::send(message: 'Record removed successfully.');
    }
}
