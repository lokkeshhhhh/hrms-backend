<?php

namespace App\Models;

use App\Enums\Employee\DocumentStatus;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeDocument extends Model
{
    use HasFactory, HasPublicUuid, SoftDeletes;

    protected $fillable = [
        'managed_file_id', 'file_name', 'file_path', 'mime_type', 'file_size', 'document_number', 'issue_date', 'expiry_date',
        'issuing_authority', 'status', 'actioned_by', 'actioned_at', 'action_reason',
        'physically_received_by', 'physically_received_at', 'remarks',
    ];

    protected $with = ['managedFile'];

    protected $hidden = ['file_path', 'managed_file_id', 'managedFile', 'remarks', 'deleted_at'];

    protected $appends = ['document_url', 'status_label'];

    protected $casts = [
        'status' => DocumentStatus::class,
        'file_size' => 'integer',
        'issue_date' => 'date:Y-m-d',
        'expiry_date' => 'date:Y-m-d',
        'actioned_at' => 'datetime',
        'physically_received_at' => 'datetime',
        'remarks' => 'array',
    ];

    public function managedFile(): BelongsTo
    {
        return $this->belongsTo(ManagedFile::class);
    }

    protected function fileName(): Attribute
    {
        return Attribute::get(fn ($value) => $this->managedFile?->original_filename ?? $value);
    }

    protected function mimeType(): Attribute
    {
        return Attribute::get(fn ($value) => $this->managedFile?->mime_type ?? $value);
    }

    protected function fileSize(): Attribute
    {
        return Attribute::get(fn ($value) => $this->managedFile?->size_bytes ?? $value);
    }

    public function documentRequest(): BelongsTo
    {
        return $this->belongsTo(EmployeeDocumentRequest::class, 'employee_document_request_id');
    }

    public function actionedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actioned_by');
    }

    public function physicalReceiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'physically_received_by');
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn () => $this->status?->label());
    }

    protected function documentUrl(): Attribute
    {
        return Attribute::make(get: fn () => route('employee.documents.download', $this));
    }
}
