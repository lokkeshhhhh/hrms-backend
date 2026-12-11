<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeDocumentType extends Model
{
    use HasFactory;

    protected $table = 'employee_document_types';

    protected $fillable = [
        'name',
        'description',
        'status',
        'is_physically_receivable',
    ];

    protected $hidden = ['created_at', 'updated_at'];

    public function employeeDocuments(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class, 'employee_document_type_id', 'id');
    }

    // * Scopes
    /**
     * Scope a query to only include active types.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', true);
    }
}
