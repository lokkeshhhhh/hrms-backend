<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

final class EmployeeSettlement extends Model
{
    use HasPublicUuid;

    protected $fillable = ['currency', 'items', 'net_minor', 'calculated_by'];

    protected $hidden = ['employee_id', 'calculated_by', 'approved_by', 'payment_recorded_by'];

    protected $casts = [
        'items' => 'array',
        'net_minor' => 'integer',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
    ];
}
