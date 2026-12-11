<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssignKPI extends Model
{
    use HasFactory;

    protected $table = 'assign_kpis';

    protected $fillable = [
        'assigned_by',
        'user_id',
        'report_date',
        'average_rating',
        'remarks',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'user_id', 'user_id');
    }

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by', 'id');
    }
}
