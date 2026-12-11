<?php

namespace App\Models;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EmployeeDocument extends Model
{
    use HasFactory;

    public static $options = [
        'Aadhaar Card',
        'PAN Card',
        '10th Marksheet',
        '3 months Salary Slips',
        'Experience Letter',
        'Bank Document (Cancelled Cheque or First page of Bank Passbook)',
        'Other Document 1',
        'Other Document 2',
        'Other Document 3',
    ];

    protected $table = 'employee_documents';

    protected $fillable = [
        'employee_id',
        'employee_document_type_id',
        'document_field',
        'document',
        'is_physically_received',
        'document_status',
    ];

    protected $with = [
        'employee',
        'documentType',
    ];

    protected $appends = [
        'document_url',
    ];

    /*
        * status
        0 - REJECTED
        1 - APPROVED
        2 - PENDING (DEFAULT)
        3 - PENDING UPLOAD
    */

    // * Relations
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    public function remarks(): HasMany
    {
        return $this->hasMany(EmployeeDocumentRemark::class, 'employee_document_id', 'id');
    }

    public function latestRemark(): HasOne
    {
        return $this->remarks()->one()->ofMany('created_at')->where('is_visible', true);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(EmployeeDocumentType::class, 'employee_document_type_id', 'id');
    }

    // * Attributes
    protected function documentUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->document ? route('employee.documents.download', $this) : null,
        );
    }

    // * Scopes
    public function scopeType(Builder $query, int $type): void
    {
        $query->where('type', $type);
    }

    public function scopeFor(Builder $query, int $employeeId): void
    {
        $query->where('employee_id', $employeeId);
    }

    public function scopePendingVerification(Builder $query): void
    {
        $query->where('document_status', 2);
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('document_status', 1);
    }

    public function scopeRejected(Builder $query): void
    {
        $query->where('document_status', 0);
    }

    public function scopePendingUpload(Builder $query): void
    {
        $query->where('document_status', 3);
    }
}
