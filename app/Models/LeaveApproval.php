<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveApproval extends Model
{
    use HasFactory;

    protected $table = 'leave_approvals';

    protected $fillable = [
        'leave_id',
        'manager_id',
        'status',
    ];

    /*
        LeaveApproval::status = [
            0 => 'Rejected',
            1 => 'Approved',
            2 => 'Pending'
        ];
    */

    public function Leave(): BelongsTo
    {
        return $this->belongsTo(Leave::class, 'leave_id', 'id');
    }

    public function Manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id', 'id');
    }
}
