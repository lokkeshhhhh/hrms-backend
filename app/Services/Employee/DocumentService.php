<?php

namespace App\Services\Employee;

use App\Enums\Employee\DocumentRequestStatus;
use App\Enums\Employee\DocumentStatus;
use App\Events\EmployeeDocumentAccessed;
use App\Models\Country;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\EmployeeDocumentRequest;
use App\Models\EmployeeDocumentType;
use App\Models\User;
use App\Support\ApiPagination;
use App\Support\PrivateMedia;
use App\Traits\Encrypt;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class DocumentService
{
    use Encrypt;

    public function __construct(private readonly ReferenceService $references) {}

    public function documentTypes(ApiPagination $page, ?int $employeeId = null): LengthAwarePaginator
    {
        $types = EmployeeDocumentType::query();
        if ($employeeId !== null) {
            $employee = Employee::findOrFail($employeeId);
            $types->active()->whereNotIn('id', $employee->documentRequests()
                ->where('employee_document_type_id', '!=', config('variable.other_employee_document_type_id'))
                ->select('employee_document_type_id'));
        }

        return $types->forListing()->paginate($page->perPage, page: $page->page);
    }

    public function createType(array $data): EmployeeDocumentType
    {
        $prefix = Str::limit(Str::slug($data['name']) ?: 'document', 70, '');
        $data['code'] ??= rtrim($prefix, '-').'-'.Str::lower((string) Str::ulid());
        $type = new EmployeeDocumentType;
        $this->updateType($type, $data);

        return $type->refresh();
    }

    public function updateType(EmployeeDocumentType $type, array $data): void
    {
        DB::transaction(function () use ($type, $data) {
            if ($type->exists) {
                $type = EmployeeDocumentType::query()->lockForUpdate()->findOrFail($type->id);
            }
            if ($data['is_physically_required'] ?? $type->is_physically_required) {
                $data['is_physically_receivable'] = true;
            }
            $type->fill($data)->save();

            if ($type->wasChanged('is_physically_required') && ! $type->is_physically_required) {
                $type->documentRequests()
                    ->where('status', DocumentRequestStatus::PendingPhysicalReceipt->value)
                    ->update(['status' => DocumentRequestStatus::Fulfilled->value]);
            }
        });
    }

    public function setTypeStatus(EmployeeDocumentType $type, bool $status): void
    {
        $type->status = (int) $status;
        $type->save();
    }

    public function employeeForToken(string $token, bool $lock = false): Employee
    {
        $id = $this->decrypt($token);
        $employee = $id ? Employee::query()->when($lock, fn ($query) => $query->lockForUpdate())->find($id) : null;
        abort_unless($employee, 400, 'Invalid onboarding link.');

        return $employee;
    }

    public function assertUploadOpen(Employee $employee): void
    {
        abort_if($employee->is_doc_link_expired || $this->linkExpiredByDate($employee), 410, 'The onboarding link has expired.');
    }

    public function uploadDocumentsReferences(string $hashedID): array
    {
        $employee = $this->employeeForToken($hashedID);
        $dateExpired = $this->linkExpiredByDate($employee);
        $canAccess = ! $dateExpired && ! $employee->is_doc_link_expired;
        $message = match (true) {
            $dateExpired => 'The link has expired, contact the Global Lancers HR team to re-activate the link.',
            ! $canAccess => 'Document verification is under process. If you have any queries, please contact the Global Lancers HR team.',
            default => '',
        };
        $employeeDocuments = $canAccess
            ? $this->requestedUploads($employee)->map(fn (EmployeeDocumentRequest $request) => $request->only([
                'id', 'employee_document_type_id', 'document_field',
            ]) + [
                'due_date' => $request->due_date?->toDateString(),
                'status' => $request->status->value,
                'document_status' => $request->status->legacyStatus(),
                'document_url' => null,
                'document_type' => $request->documentType,
                'upload_key' => 'documents['.$request->id.']',
            ])->all()
            : [];
        $countryPhoneCodes = Country::whereNotNull('phonecode')->pluck('phonecode');
        $totalReferences = count($employee->references);

        return compact('hashedID', 'canAccess', 'message', 'employeeDocuments', 'countryPhoneCodes', 'totalReferences');
    }

    private function linkExpiredByDate(Employee $employee): bool
    {
        return ! $employee->doc_link_expiry_date || Carbon::parse($employee->doc_link_expiry_date)->endOfDay()->isPast();
    }

    public function uploadField(EmployeeDocumentRequest $request): string
    {
        // PHP normalizes spaces and periods in legacy multipart field names.
        return str_replace([' ', '.'], '_', $request->document_field ?? $request->documentType->name);
    }

    public function legacyCandidateField(EmployeeDocumentRequest $request): string
    {
        return $this->uploadField($request).'_'.$request->employee_document_type_id;
    }

    public function requestedUploads(Employee $employee, bool $lock = false): Collection
    {
        return $employee->documentRequests()->with('documentType')
            ->whereIn('status', [DocumentRequestStatus::PendingUpload->value, DocumentRequestStatus::Rejected->value])
            ->when($lock, fn ($query) => $query->lockForUpdate())->oldest('id')->get();
    }

    public function storeDocumentsAndReferences(string $token, array $data): void
    {
        $newPaths = [];
        try {
            DB::transaction(function () use ($token, $data, &$newPaths) {
                $employee = $this->employeeForToken($token, lock: true);
                $this->assertUploadOpen($employee);
                // Lock the employee's document policies before taking any request locks.
                EmployeeDocumentType::withTrashed()
                    ->whereIn('id', $employee->documentRequests()->select('employee_document_type_id'))
                    ->orderBy('id')->sharedLock()->get(['id']);
                $requests = $this->requestedUploads($employee, lock: true);
                $files = $data['documents'] ?? [];
                if (array_diff_key($files, $requests->keyBy('id')->all()) !== []) {
                    throw ValidationException::withMessages(['documents' => 'Requested documents changed. Reload the upload form.']);
                }

                foreach ($requests->groupBy($this->legacyCandidateField(...)) as $key => $matchingRequests) {
                    $legacyFile = $data[$key] ?? null;
                    if ($legacyFile && $matchingRequests->count() !== 1) {
                        throw ValidationException::withMessages(['documents' => 'Use the request ID upload fields for documents that share a name.']);
                    }
                    foreach ($matchingRequests as $request) {
                        $file = $files[$request->id] ?? $legacyFile;
                        if ($legacyFile && isset($files[$request->id])) {
                            throw ValidationException::withMessages(['documents' => 'Submit one file per document request.']);
                        }
                        if (! $file instanceof UploadedFile) {
                            if ($request->documentType->is_mandatory || isset($data['document_metadata'][$request->id])) {
                                throw ValidationException::withMessages(['documents' => 'A requested file is missing. Reload the upload form.']);
                            }

                            continue;
                        }
                        $this->saveUpload($request, $file, $newPaths, metadata: $data['document_metadata'][$request->id] ?? []);
                    }
                }
                if ($employee->references === [] && ! empty($data['references'])) {
                    $this->references->append($employee, $data['references']);
                }
                $employee->update(['is_doc_link_expired' => true]);
            });
        } catch (Throwable $error) {
            $this->discardUploads($newPaths);
            throw $error;
        }
    }

    public function requestDocuments(Employee $employee, array $typeIds, array $otherLabels, array $requests, int $actor): void
    {
        $otherType = (int) config('variable.other_employee_document_type_id');
        foreach ($typeIds as $typeId) {
            $requests[] = ['employee_document_type_id' => $typeId];
        }
        foreach ($otherLabels as $label) {
            $requests[] = ['employee_document_type_id' => $otherType, 'document_field' => $label];
        }

        $types = EmployeeDocumentType::active()->whereKey(array_column($requests, 'employee_document_type_id'))->sharedLock()->get()->keyBy('id');
        foreach ($requests as $attributes) {
            $type = $types->get($attributes['employee_document_type_id']);
            if (! $type) {
                throw ValidationException::withMessages(['document_requests' => 'Select an active document type or configure the custom document type.']);
            }
            $this->requestDocument($employee, $type, $attributes['document_field'] ?? null, $actor, $attributes);
        }
    }

    public function requestDocument(Employee $employee, EmployeeDocumentType $type, ?string $label, int $actor, array $options = []): EmployeeDocumentRequest
    {
        // All callers lock the employee before creating or reusing a request.
        $request = $employee->documentRequests()->firstOrNew([
            'employee_document_type_id' => $type->id,
            'document_field' => $label,
        ]);
        if (! $request->exists) {
            $request->fill([
                'requested_by' => $actor,
                'due_date' => $options['due_date'] ?? null,
                'status' => DocumentRequestStatus::PendingUpload,
            ]);
            $this->recordRemark($request, 'requested', $options['remarks'] ?? 'Document requested.', $actor);
        }

        return $request->setRelation('documentType', $type);
    }

    public function findRequest(int $id, bool $lock = false): EmployeeDocumentRequest
    {
        $requests = EmployeeDocumentRequest::whereHas('employee');
        if (! $lock) {
            return $requests->with('documentType')->findOrFail($id);
        }

        // Take locks in the same order as a policy update to keep fulfillment consistent.
        $typeId = (clone $requests)->findOrFail($id, ['employee_document_type_id'])->employee_document_type_id;
        $type = EmployeeDocumentType::withTrashed()->sharedLock()->findOrFail($typeId);

        return $requests->lockForUpdate()->findOrFail($id)->setRelation('documentType', $type);
    }

    public function download(EmployeeDocument $document): StreamedResponse
    {
        $employee = $document->documentRequest?->employee;
        abort_unless($employee, 404);

        $download = PrivateMedia::downloadPath($document->file_path, $document->file_name);
        EmployeeDocumentAccessed::dispatch($employee, 'Employee document downloaded.');

        return $download;
    }

    public function remarks(int $id, ApiPagination $page): LengthAwarePaginator
    {
        $request = $this->findRequest($id);
        $entries = $this->remarkEntries($request, $request->id);
        foreach ($request->submissions()->select(['id', 'remarks'])->lazyById() as $submission) {
            $entries = array_merge($entries, $this->remarkEntries($submission, $request->id));
        }
        $remarks = $page->slice(collect($entries)->sortByDesc('created_at')->values()->all());
        $actors = User::whereKey(array_values(array_filter(array_column($remarks->items(), 'action_by'))))->get(['id', 'name'])->keyBy('id');

        return $remarks->through(fn ($entry) => $entry + [
            'employee_document_id' => $request->id,
            'action_by_user' => $actors->get($entry['action_by'] ?? null),
        ]);
    }

    private function remarkEntries(EmployeeDocumentRequest|EmployeeDocument $record, int $requestId): array
    {
        $entries = [];
        $source = $record instanceof EmployeeDocument ? 'submission' : 'request';
        foreach ($record->remarks ?? [] as $index => $entry) {
            $entries[] = $entry + [
                'id' => "$source-{$record->id}-$index",
                'employee_document_request_id' => $requestId,
                'submission_id' => $record instanceof EmployeeDocument ? $record->id : null,
            ];
        }

        return $entries;
    }

    public function uploadedDocuments(?int $employeeId, bool $canDownload, ApiPagination $page): LengthAwarePaginator
    {
        return EmployeeDocumentRequest::whereHas('employee')
            ->when($employeeId !== null, fn ($query) => $query->where('employee_id', $employeeId))
            ->with(['employee:id,fname,mname,lname', 'documentType', 'latestSubmission'])
            ->withCount('submissions')->orderBy('employee_id')->orderBy('id')
            ->paginate($page->perPage, page: $page->page)
            ->through(function (EmployeeDocumentRequest $request) use ($canDownload) {
                $latest = $request->latestSubmission;
                if ($latest) {
                    $this->limitSubmissionFields($latest, $request, $canDownload);
                }

                return $request->only([
                    'id', 'employee_id', 'employee_document_type_id', 'document_field', 'requested_by',
                    'created_at', 'updated_at', 'submissions_count',
                ]) + [
                    'due_date' => $request->due_date?->toDateString(),
                    'status' => $request->status->value,
                    'status_label' => $request->status_label,
                    'document_status' => $request->status->legacyStatus(),
                    'document' => $latest ? basename($latest->file_path) : null,
                    'document_url' => $canDownload ? $latest?->document_url : null,
                    'is_physically_received' => (int) ($latest?->physically_received_at !== null),
                    'document_type' => $request->documentType,
                    'employee' => $request->employee,
                    'submission_id' => $latest?->id,
                    'latest_submission' => $latest,
                ];
            });
    }

    public function submissions(int $requestId, bool $canDownload, ApiPagination $page): LengthAwarePaginator
    {
        $request = EmployeeDocumentRequest::whereHas('employee')->with('documentType')->findOrFail($requestId);

        return $request->submissions()->latest('id')->paginate($page->perPage, page: $page->page)
            ->through(fn (EmployeeDocument $document) => $this->limitSubmissionFields($document, $request, $canDownload));
    }

    private function limitSubmissionFields(EmployeeDocument $document, EmployeeDocumentRequest $request, bool $canDownload): EmployeeDocument
    {
        if (! $canDownload) {
            $document->makeHidden(['document_url']);
            if ($request->documentType->is_sensitive) {
                $document->makeHidden(['document_number', 'issuing_authority']);
            }
        }

        return $document;
    }

    public function verify(int $id, DocumentStatus $status, ?string $remarks, int $actor, ?int $expectedSubmission): void
    {
        DB::transaction(function () use ($id, $status, $remarks, $actor, $expectedSubmission) {
            $request = $this->findRequest($id, lock: true);
            $document = $this->latestSubmission($request, $expectedSubmission);
            $document->fill([
                'status' => $status,
                'actioned_by' => $actor,
                'actioned_at' => now(),
                'action_reason' => $remarks,
            ]);
            $this->recordRemark($document, 'reviewed', $remarks ?? 'Marked as verified.', $actor, visible: true);
            $this->updateRequestStatus($request, $document);
        });
    }

    public function replace(int $id, array $data, int $actor): void
    {
        $newPaths = [];
        try {
            DB::transaction(function () use ($id, $data, $actor, &$newPaths) {
                $request = $this->findRequest($id, lock: true);
                if (isset($data['submission_id'])) {
                    $this->latestSubmission($request, (int) $data['submission_id']);
                }
                $file = $data['document'] ?? $data[$this->uploadField($request)] ?? null;
                abort_unless($file instanceof UploadedFile, 422, 'The requested document field has changed.');
                $this->saveUpload($request, $file, $newPaths, $actor, $data['metadata'] ?? []);
            });
        } catch (Throwable $error) {
            $this->discardUploads($newPaths);
            throw $error;
        }
    }

    public function add(array $data, int $actor): void
    {
        $newPaths = [];
        try {
            DB::transaction(function () use ($data, $actor, &$newPaths) {
                $employee = Employee::query()->lockForUpdate()->findOrFail($data['id']);
                $type = EmployeeDocumentType::active()->sharedLock()->findOrFail($data['employee_document_type_id']);
                $request = $this->requestDocument($employee, $type, $data['document_field'] ?? null, $actor);
                $this->saveUpload($request, $data['document'], $newPaths, $actor, $data['metadata'] ?? [], $data['remarks']);
            });
        } catch (Throwable $error) {
            $this->discardUploads($newPaths);
            throw $error;
        }
    }

    public function markDocumentAsReceived(int $id, int $actor, ?int $expectedSubmission): void
    {
        DB::transaction(function () use ($id, $actor, $expectedSubmission) {
            $request = $this->findRequest($id, lock: true);
            abort_unless($request->documentType->is_physically_required || $request->documentType->is_physically_receivable, 422, 'This document does not accept a physical copy.');
            $document = $this->latestSubmission($request, $expectedSubmission);
            if ($document->physically_received_at) {
                return;
            }
            $document->fill(['physically_received_by' => $actor, 'physically_received_at' => now()]);
            $this->recordRemark($document, 'physical_receipt', 'Document was received physically.', $actor);
            $this->updateRequestStatus($request, $document);
        });
    }

    public function remove(int $id, int $actor, ?int $expectedSubmission): void
    {
        DB::transaction(function () use ($id, $actor, $expectedSubmission) {
            $request = $this->findRequest($id, lock: true);
            if ($expectedSubmission !== null) {
                $this->latestSubmission($request, $expectedSubmission);
            }
            $this->recordRemark($request, 'removed', 'Document request removed.', $actor);
            $request->submissions()->delete();
            $request->delete();
        });
    }

    public function saveUpload(EmployeeDocumentRequest $request, UploadedFile $file, array &$newPaths, ?int $actor = null, array $metadata = [], ?string $remarks = null): void
    {
        $request = $this->findRequest($request->id, lock: true);
        $metadata = DocumentUploadPolicy::validate($request->documentType, $file, $metadata);
        $directory = 'employee-documents/'.$request->employee_id;
        $filename = PrivateMedia::store($file, $this->uploadField($request), $directory);
        $newPaths[] = $path = PrivateMedia::path($directory, $filename);

        $document = $request->submissions()->make($metadata + [
            'file_name' => Str::limit($file->getClientOriginalName(), 191, ''),
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'status' => $request->documentType->requires_verification ? DocumentStatus::PendingVerification : DocumentStatus::Verified,
        ]);
        $message = $actor === null ? 'Document uploaded by hiree.' : 'Document uploaded by admin team.';
        $this->recordRemark($document, 'uploaded', $remarks ? $message.' '.$remarks : $message, $actor);
        $this->updateRequestStatus($request, $document);
    }

    private function latestSubmission(EmployeeDocumentRequest $request, ?int $expectedSubmission): EmployeeDocument
    {
        $document = $request->latestSubmission()->first();
        abort_if($expectedSubmission !== null && $expectedSubmission !== $document?->id, 409, 'This document has a newer submission. Reload the document list.');
        abort_unless($document, 422, 'Upload a document first.');

        return $document;
    }

    private function updateRequestStatus(EmployeeDocumentRequest $request, EmployeeDocument $document): void
    {
        $status = match ($document->status) {
            DocumentStatus::Rejected => DocumentRequestStatus::Rejected,
            DocumentStatus::PendingVerification => DocumentRequestStatus::PendingVerification,
            DocumentStatus::Verified => $request->documentType->is_physically_required && ! $document->physically_received_at
                ? DocumentRequestStatus::PendingPhysicalReceipt : DocumentRequestStatus::Fulfilled,
        };
        $request->update(['status' => $status]);
    }

    public function recordRemark(EmployeeDocumentRequest|EmployeeDocument $record, string $event, string $message, ?int $actor, bool $visible = false): void
    {
        $remarks = $record->remarks ?? [];
        $timestamp = now()->toDateTimeString();
        $remarks[] = [
            'event' => $event,
            'action_by' => $actor,
            'remarks' => $message,
            'is_visible' => $visible,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ];
        $record->remarks = $remarks;
        $record->save();
    }

    public function discardUploads(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk('local')->delete($paths);
        }
    }
}
