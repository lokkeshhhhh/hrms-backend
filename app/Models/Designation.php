<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Designation extends Model
{
    use HasFactory;

    protected $table = 'designations';

    protected $fillable = [
        'name',
        'department_id',
        'sub_department_id',
        'level',
        'threshold_high_salary',
        'threshold_low_salary',
        'status',
        'order_id',
        'range_start',
        'range_end',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Dropdown::class, 'order_id', 'id');
    }

    public function subDepartment(): BelongsTo
    {
        return $this->belongsTo(SubDepartment::class, 'sub_department_id', 'id');
    }
}
