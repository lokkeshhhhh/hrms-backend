<?php

namespace App\Services\Employee;

use App\Enums\Employee\DocumentStatus;
use App\Events\DocumentReceivedPhysically;
use App\Events\DocumentRecordCreated;
use App\Events\DocumentUploaded;
use App\Events\DocumentVerificationStatusUpdated;
use App\Events\EmployeeDocumentAccessed;
use App\Models\Country;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\EmployeeDocumentType;
use App\Support\PrivateMedia;
use App\Traits\Encrypt;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class DocumentService
{
    use Encrypt;

    public function __construct(private readonly ReferenceService $references) {}

    public function documentTypes(): Collection
    {
        return EmployeeDocumentType::latest('name')->oldest('status')->get();
    }

    public function createType(array $data): EmployeeDocumentType
    {
        $type = new EmployeeDocumentType;
        $this->updateType($type, $data);

        return $type;
    }

    public function updateType(EmployeeDocumentType $type, array $data): void
    {
        $type->name = ucwords($data['name']);
        $type->description = $data['description'] ?? null;
        $type->is_physically_receivable = $data['is_physically_receivable'] ?? false;
        $type->save();
    }

    public function setTypeStatus(EmployeeDocumentType $type, bool $status): void
    {
        $type->status = $status;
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
            ? $this->uploadableDocuments($employee)->map(fn (EmployeeDocument $document) => $document->only([
                'id', 'employee_document_type_id', 'document_field', 'document_status',
            ]) + ['document_url' => null, 'document_type' => $document->documentType])->all()
            : [];
        $countryPhoneCodes = Country::whereNotNull('phonecode')->pluck('phonecode');
        $totalReferences = count($employee->references);

        return compact('hashedID', 'canAccess', 'message', 'employeeDocuments', 'countryPhoneCodes', 'totalReferences');
    }

    private function linkExpiredByDate(Employee $employee): bool
    {
        return ! $employee->doc_link_expiry_date || Carbon::parse($employee->doc_link_expiry_date)->endOfDay()->isPast();
    }

    public function uploadField(EmployeeDocument $document): string
    {
        // PHP normalizes spaces and periods in multipart field names.
        return str_replace([' ', '.'], '_', $document->document_field ?? $document->documentType->name);
    }

    public function requestedUploads(Employee $employee, bool $lock = false): Collection
    {
        return $this->uploadableDocuments($employee, $lock)
            ->groupBy(fn (EmployeeDocument $document) => $this->uploadField($document).'_'.$document->employee_document_type_id);
    }

    private function uploadableDocuments(Employee $employee, bool $lock = false): Collection
    {
        return $employee->employeeDocuments()->without('employee')
            ->whereIn('document_status', [DocumentStatus::Rejected->value, DocumentStatus::PendingUpload->value])
            ->when($lock, fn ($query) => $query->lockForUpdate())->oldest('id')->get();
    }

    public function storeDocumentsAndReferences(string $token, array $files, array $references): void
    {
        $newPaths = [];
        $oldPaths = [];
        try {
            DB::transaction(function () use ($token, $files, $references, &$newPaths, &$oldPaths) {
                $employee = $this->employeeForToken($token, lock: true);
                $this->assertUploadOpen($employee);
                $documents = $this->requestedUploads($employee, lock: true);

                // HR can change the requested documents between validation and submission.
                if ($documents->keys()->diff(array_keys($files))->isNotEmpty()) {
                    throw ValidationException::withMessages(['documents' => 'Requested documents changed. Reload the upload form.']);
                }
                foreach ($documents as $key => $matchingDocuments) {
                    // Legacy records can share the same upload field for a repeated request.
                    foreach ($matchingDocuments as $document) {
                        if ($document->document) {
                            $oldPaths[] = $this->path($document);
                        }
                        $this->saveUpload($document, $files[$key], $newPaths, false);
                    }
                }
                if ($employee->references === [] && $references !== []) {
                    $this->references->append($employee, $references);
                }
                $employee->is_doc_link_expired = true;
                $employee->save();
            });
        } catch (Throwable $error) {
            $this->discardUploads($newPaths);
            throw $error;
        }
        $this->discardUploads($oldPaths);
    }

    public function requestDocuments(Employee $employee, array $typeIds, array $otherLabels): void
    {
        $otherType = (int) config('variable.other_employee_document_type_id');
        if ($otherLabels !== [] && ! EmployeeDocumentType::active()->whereKey($otherType)->exists()) {
            throw ValidationException::withMessages(['other_document_fields' => 'Configure the other document type before requesting custom documents.']);
        }

        foreach ($typeIds as $typeId) {
            $this->requestDocument($employee, ['employee_document_type_id' => $typeId, 'document_field' => null]);
        }
        foreach ($otherLabels as $label) {
            $this->requestDocument($employee, ['employee_document_type_id' => $otherType, 'document_field' => $label]);
        }
    }

    private function requestDocument(Employee $employee, array $attributes): void
    {
        $document = $employee->employeeDocuments()->firstOrCreate($attributes);
        if ($document->wasRecentlyCreated) {
            DocumentRecordCreated::dispatch($document);
        }
    }

    public function find(int $id, bool $lock = false): EmployeeDocument
    {
        return EmployeeDocument::query()->whereHas('employee')
            ->when($lock, fn ($query) => $query->lockForUpdate())->findOrFail($id);
    }

    public function download(EmployeeDocument $document): StreamedResponse
    {
        $employee = $document->employee;
        abort_unless($employee, 404);

        $download = PrivateMedia::download('employee-documents/'.$document->employee_id, $document->document);
        EmployeeDocumentAccessed::dispatch($employee, 'Employee document downloaded.');

        return $download;
    }

    public function remarks(int $id): Collection
    {
        return $this->find($id)->remarks()->with('actionByUser:id,name')->latest()->get();
    }

    public function uploadedDocuments(?int $selectedEmployeeID): array
    {
        $employees = Employee::select(['id', 'fname', 'mname', 'lname'])->get();
        $singleEmployee = $selectedEmployeeID !== null;
        $employeeDocuments = EmployeeDocument::query()->whereHas('employee')
            ->when($singleEmployee, fn ($query) => $query->where('employee_id', $selectedEmployeeID))
            ->with('employee:id,fname,mname,lname')->oldest('employee_id')->get();
        $uploadedDocumentIds = $employeeDocuments->where('employee_document_type_id', '!=', config('variable.other_employee_document_type_id'))->pluck('employee_document_type_id');
        $remainingDocuments = EmployeeDocumentType::active()->whereNotIn('id', $uploadedDocumentIds)->get();

        return compact('employeeDocuments', 'singleEmployee', 'employees', 'selectedEmployeeID', 'remainingDocuments');
    }

    public function verify(int $id, DocumentStatus $status, ?string $remarks): void
    {
        DB::transaction(function () use ($id, $status, $remarks) {
            $document = $this->find($id, lock: true);
            abort_if(! $document->document, 422, 'Upload the document before verifying it.');

            $document->document_status = $status;
            $document->save();
            DocumentVerificationStatusUpdated::dispatch($document, $remarks ?? 'Marked as verified.');
        });
    }

    public function replace(int $id, array $files): void
    {
        $newPaths = [];
        try {
            $oldPath = DB::transaction(function () use ($id, $files, &$newPaths) {
                $document = $this->find($id, lock: true);
                $file = $files[$this->uploadField($document)] ?? null;
                abort_unless($file instanceof UploadedFile, 422, 'The requested document field has changed.');
                $oldPath = $document->document ? $this->path($document) : null;
                $this->saveUpload($document, $file, $newPaths);

                return $oldPath;
            });
        } catch (Throwable $error) {
            $this->discardUploads($newPaths);
            throw $error;
        }
        if ($oldPath) {
            $this->discardUploads([$oldPath]);
        }
    }

    public function add(array $data): void
    {
        $newPaths = [];
        try {
            DB::transaction(function () use ($data, &$newPaths) {
                $employee = Employee::query()->lockForUpdate()->findOrFail($data['id']);
                $document = $employee->employeeDocuments()->make([
                    'employee_document_type_id' => $data['employee_document_type_id'],
                    'document_field' => $data['document_field'] ?? null,
                ]);
                $this->saveUpload($document, $data['document'], $newPaths, remarks: $data['remarks']);
            });
        } catch (Throwable $error) {
            $this->discardUploads($newPaths);
            throw $error;
        }
    }

    public function markDocumentAsReceived(int $id): void
    {
        DB::transaction(function () use ($id) {
            $document = $this->find($id, lock: true);
            if ($document->is_physically_received) {
                return;
            }
            $document->is_physically_received = true;
            $document->save();
            DocumentReceivedPhysically::dispatch($document);
        });
    }

    public function remove(int $id): void
    {
        $path = DB::transaction(function () use ($id) {
            $document = $this->find($id, lock: true);
            $path = $document->document ? $this->path($document) : null;
            $document->delete();

            return $path;
        });
        if ($path) {
            $this->discardUploads([$path]);
        }
    }

    public function saveUpload(EmployeeDocument $document, UploadedFile $file, array &$newPaths, bool $admin = true, ?string $remarks = null): void
    {
        $document->document = PrivateMedia::store($file, $this->uploadField($document), 'employee-documents/'.$document->employee_id);
        $newPaths[] = $this->path($document);
        $document->document_status = DocumentStatus::PendingVerification;
        $document->save();
        DocumentUploaded::dispatch($document, $admin, $remarks);
    }

    public function discardUploads(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk('local')->delete($paths);
        }
    }

    private function path(EmployeeDocument $document): string
    {
        return PrivateMedia::path('employee-documents/'.$document->employee_id, $document->document);
    }
}
