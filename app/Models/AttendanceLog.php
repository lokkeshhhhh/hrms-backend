<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceLog extends Model
{
    use HasFactory;

    protected $table = 'attendace_logs';

    protected $fillable = [
        'user_id',
        'date',
        'total_duration',
        'is_half',
        'is_auto_clockout',
        'leave_type',
    ];

    // * Flag types
    // Type 1 (SCI) => Single clock in of less than 8.5 hours.
    // Type 2 (TBT) => Total break time across multiple clock-ins not exceeding more than 15 minutes.
    // Type 3 (CWT) => Clockin but no timelogs.
    // Type 4 (FD) => Full day, timelog duration below 6 hours.
    // Type 5 (HD) => Half day, timelog duration below 3 hours.

    // * is_half
    // 0 - Absent (default)
    // 1 - Half Day
    // 2 - Full Day

    // * leave_type
    // 0 - Holiday
    // leave_type_id from leave model
    // unsanctioned_leave_type_id
    // null (default)

    // * is_auto_clockout
    // 0/false - No (default)
    // 1/true - Yes

    public function user()
    {
        return $this->belongsTo(User::class)->select('id', 'name');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'user_id', 'user_id')->whereDate('created_at', '=', date('Y-m-d', strtotime($this->date)))->select('id', 'user_id', 'clock_out_time', 'clock_in_time');
    }

    public function latestAttendanceLogRemarks()
    {
        return $this->hasOne(AttendanceLogRemark::class, 'attendance_log_id', 'id')->select('id', 'remarks')->latestOfMany();
    }
}
