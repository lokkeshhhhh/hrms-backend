<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    use HasFactory;

    protected $table = 'leave_types';

    protected $fillable = [
        'name',
        'is_admin_only',
        'intern_monthly_quota',
        'employee_monthly_quota',
        'contract_hiree_monthly_quota',
        'status',
    ];
}
