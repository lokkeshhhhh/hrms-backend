<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssignedBadge extends Model
{
    use HasFactory;

    protected $table = 'assigned_badges';

    protected $fillable = [
        'employee_id',
        'badge_id',
        'start_date',
        'end_date',
        'is_revoked',
        'remarks',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    public function badge()
    {
        return $this->belongsTo(Badge::class);
    }
}
