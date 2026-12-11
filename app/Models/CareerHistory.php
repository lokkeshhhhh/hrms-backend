<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CareerHistory extends Model
{
    use HasFactory;

    protected $table = 'career_histories';

    protected $fillable = [
        'employee_id',
        'effective_date',
        'dropdown_id',
        'ctc',
        'basic_salary',
        'previous_ctc',
        'previous_basic_salary',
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

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }

    public function subDepartment()
    {
        return $this->belongsTo(SubDepartment::class, 'sub_department_id', 'id');
    }

    public function designation()
    {
        return $this->belongsTo(Designation::class, 'designation_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function dropdown()
    {
        return $this->belongsTo(Dropdown::class, 'dropdown_id', 'id');
    }
}
