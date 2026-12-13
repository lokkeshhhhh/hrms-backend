<?php

namespace App\Models;

use App\Enums\Employee\DocumentRequestStatus;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeDocumentRequest extends Model
{
    use HasPublicUuid, SoftDeletes;

    protected $fillable = [
        'employee_document_type_id', 'requested_by', 'document_field',
        'due_date', 'status', 'remarks',
    ];

    protected $casts = [
        'status' => DocumentRequestStatus::class,
        'due_date' => 'date:Y-m-d',
        'remarks' => 'array',
    ];

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn () => $this->status?->label());
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(EmployeeDocumentType::class, 'employee_document_type_id')->withTrashed();
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    public function latestSubmission(): HasOne
    {
        return $this->hasOne(EmployeeDocument::class)->latestOfMany();
    }
}
