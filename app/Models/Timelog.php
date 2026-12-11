<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Timelog extends Model
{
    /*
        status = [
            0 => 'Rejected',
            1 => 'Approved',
            2 => 'Pending',
            3 => 'Resubmit',
        ]
    */
    use HasFactory;

    protected $table = 'timelogs';

    protected $appends = ['total_duration'];

    protected $fillable = [
        'user_id',
        'project_id',
        'start_time',
        'end_time',
        'status',
        'date',
        'memo',
        'meeting_type',
        'remarks',
        'is_justified',
        'task_id',
        'sub_task_id',
        'work_status',
        'type',
    ];

    // * Type
    // 1 - unutilized
    // 2 - learning

    // * Status
    // 1 - Approved
    // 2 - Pending
    // 3 - Resubmit
    // 0 - Rejected

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function workStatus(): BelongsTo
    {
        return $this->belongsTo(Dropdown::class, 'work_status', 'id');
    }

    public function task()
    {
        return $this->belongsTo(Task::class, 'task_id', 'id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'user_id', 'user_id');
    }

    public function subTask()
    {
        return $this->belongsTo(TaskEmployee::class, 'sub_task_id', 'id');
    }

    public function timelogActionRemarks()
    {
        return $this->hasMany(TimelogActionRemark::class);
    }

    /**
     * Returns total timelog duration in in seconds as float (microsecond-precision)
     * for a given Timelog model instance.
     */
    protected function totalDuration(): Attribute
    {
        return Attribute::make(
            get: fn () => Carbon::parse($this->start_time)->diffInSeconds(Carbon::parse($this->end_time), true),
        );
    }
}
