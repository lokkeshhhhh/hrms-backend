<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveLog extends Model
{
    use HasFactory;

    protected $table = 'leave_logs';

    protected $fillable = [
        'assigner_id',
        'employee_id',
        'leave_type_id',
        'count',
        'is_credit',
        'remarks',
        'debit',
        'credit',
    ];

    public function leave()
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id', 'id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigner_id', 'id');
    }
}
