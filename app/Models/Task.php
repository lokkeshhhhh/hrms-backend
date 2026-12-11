<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'created_by',
        'completed_by',
        'priority',
        'name',
        'description',
        'deadline',
        'estimated_hours',
        'status',
        'task_completion_date',
        'type',
        'reopened_count',
        'milestone_id',
        'recurring_time_type',
        'recurring_time_value',
        'recurring_date',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id', 'id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function completedBy()
    {
        return $this->belongsTo(User::class, 'completed_by', 'id');
    }

    public function Priority()
    {
        return $this->belongsTo(Dropdown::class, 'priority', 'id');
    }

    public function taskStatus()
    {
        return $this->belongsTo(Dropdown::class, 'status', 'id');
    }

    public function taskType()
    {
        return $this->belongsTo(Dropdown::class, 'type', 'id');
    }

    public function taskEmployee()
    {
        return $this->belongsTo(TaskEmployee::class, 'id', 'task_id');
    }

    public function taskEmployees()
    {
        return $this->hasMany(TaskEmployee::class, 'task_id', 'id');
    }

    public function milestone()
    {
        return $this->belongsTo(Milestone::class, 'milestone_id', 'id');
    }

    public function Timelogs()
    {
        return $this->hasMany(Timelog::class, 'task_id', 'id');
    }

    public function completedTasks()
    {
        return $this->hasMany(TaskEmployee::class, 'task_id', 'id')->where('status', '1');
    }

    public function delayedTasks()
    {
        return $this->hasMany(TaskEmployee::class, 'task_id', 'id')->where('deadline', '<', Carbon::now())->whereIn('status', ['0', '2']);
    }

    public function openTasks()
    {
        return $this->hasMany(TaskEmployee::class, 'task_id', 'id')->whereIn('status', ['0', '2']);
    }

    public function TimelogRequests(): HasMany
    {
        return $this->hasMany(TimelogRequest::class, 'task_id', 'id');
    }
}
