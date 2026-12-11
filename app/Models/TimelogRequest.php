<?php

namespace App\Models;

use App\Support\WorkDuration;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimelogRequest extends Model
{
    use HasFactory;

    protected $table = 'timelog_requests';

    protected $appends = ['duration_seconds'];

    protected $fillable = [
        'user_id',
        'project_id',
        'start_time',
        'end_time',
        'memo',
        'status',
        'date',
        'meeting_type',
        'remarks',
        'is_justified',
        'work_status',
        'task_id',
        'sub_task_id',
        'type',
    ];

    // 1 - unutilized
    // 2 - learning
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function workStatus()
    {
        return $this->belongsTo(Dropdown::class, 'work_status', 'id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'user_id', 'user_id');
    }

    protected function durationSeconds(): Attribute
    {
        return Attribute::get(
            fn () => WorkDuration::seconds($this->start_time, $this->end_time),
        );
    }
}
