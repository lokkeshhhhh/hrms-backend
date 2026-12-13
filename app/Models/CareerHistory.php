<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CareerHistory extends Model
{
    use HasFactory, HasPublicUuid, SoftDeletes;

    protected $table = 'career_histories';

    protected $fillable = [
        'employee_id',
        'effective_date',
        'dropdown_id',
        'ctc',
        'monthly_ctc',
        'previous_ctc',
        'previous_monthly_ctc',
        'designation_id',
        'previous_designation_id',
        'department_id',
        'previous_department_id',
        'sub_department_id',
        'previous_sub_department_id',
        'has_previous_details',
        'employee_remark',
        'managment_remark',
    ];

    protected $casts = [
        'ctc' => 'decimal:2',
        'monthly_ctc' => 'decimal:2',
        'previous_ctc' => 'decimal:2',
        'previous_monthly_ctc' => 'decimal:2',
        'career_transition' => 'integer',
        'has_previous_details' => 'integer',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }

    public function subDepartment(): BelongsTo
    {
        return $this->belongsTo(SubDepartment::class, 'sub_department_id', 'id');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class, 'designation_id', 'id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function dropdown(): BelongsTo
    {
        return $this->belongsTo(Dropdown::class, 'dropdown_id', 'id');
    }
}
