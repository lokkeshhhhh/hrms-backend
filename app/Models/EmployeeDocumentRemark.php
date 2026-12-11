<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeDocumentRemark extends Model
{
    use HasFactory;

    protected $table = 'employee_document_remarks';

    protected $fillable = [
        'employee_document_id',
        'action_by',
        'remarks',
        'changes',
        'is_visible',
    ];

    public function employeeDocument(): BelongsTo
    {
        return $this->belongsTo(EmployeeDocument::class, 'employee_document_id', 'id');
    }

    public function actionByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'action_by', 'id');
    }
}
