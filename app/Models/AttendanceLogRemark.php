<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceLogRemark extends Model
{
    use HasFactory;

    protected $table = 'attendance_log_remarks';

    protected $fillable = [
        'attendance_log_id',
        'given_by',
        'is_half',
        'is_late',
        'ticket_no',
        'remarks',
    ];

    public function User()
    {
        return $this->belongsTo(User::class, 'given_by', 'id');
    }
}
