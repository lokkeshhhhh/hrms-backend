<?php

namespace App\Models;

use App\Enums\Employee\EmployeeDocumentCategory;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeDocumentType extends Model
{
    use HasFactory, HasPublicUuid, SoftDeletes;

    protected $fillable = [
        'name', 'description', 'status', 'is_physically_receivable', 'code', 'category', 'instructions',
        'is_mandatory', 'is_physically_required', 'requires_verification', 'requires_document_number',
        'requires_issue_date', 'requires_expiry_date', 'requires_issuing_authority', 'allowed_file_types',
        'max_file_size_kb', 'is_sensitive', 'sort_order',
    ];

    protected $hidden = ['created_at', 'updated_at', 'deleted_at'];

    protected $appends = ['label', 'category_label'];

    protected $casts = [
        'status' => 'integer',
        'category' => EmployeeDocumentCategory::class,
        'is_mandatory' => 'boolean',
        'is_physically_required' => 'boolean',
        'requires_verification' => 'boolean',
        'requires_document_number' => 'boolean',
        'requires_issue_date' => 'boolean',
        'requires_expiry_date' => 'boolean',
        'requires_issuing_authority' => 'boolean',
        'allowed_file_types' => 'array',
        'max_file_size_kb' => 'integer',
        'is_sensitive' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected function label(): Attribute
    {
        return Attribute::get(fn () => $this->name);
    }

    protected function categoryLabel(): Attribute
    {
        return Attribute::get(fn () => $this->category?->label());
    }

    public function scopeForListing(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name')->orderBy('id');
    }

    public function documentRequests(): HasMany
    {
        return $this->hasMany(EmployeeDocumentRequest::class);
    }

    public function employeeDocuments(): HasManyThrough
    {
        return $this->hasManyThrough(EmployeeDocument::class, EmployeeDocumentRequest::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', 1);
    }
}
