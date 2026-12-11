<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    protected $tables = 'projects';

    protected $fillable = [
        'name',
        'description',
        'owner_id',
        'company_id',
        'is_completed',
        'start_date',
        'deadline',
        'domain',
        'model',
        'lead',
        'estimated_cost',
        'buffer_time',
        'status',
    ];

    public function projectEmployee()
    {
        return $this->hasMany(ProjectEmployee::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'owner_id', 'id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id', 'id');
    }

    public function expense()
    {
        return $this->hasMany(Expense::class, 'project_id', 'id');
    }

    public function projectManager()
    {
        return $this->hasOne(ProjectManager::class, 'project_id', 'id')->where('is_sub_manager', 0);
    }

    public function projectSubManagers()
    {
        return $this->hasMany(ProjectManager::class, 'project_id', 'id')->where('is_sub_manager', '1');
    }

    public function task()
    {
        return $this->hasMany(Task::class, 'project_id', 'id');
    }

    public function Lead()
    {
        return $this->belongsTo(User::class, 'lead', 'id');
    }

    public function Milestones()
    {
        return $this->hasMany(Milestone::class, 'project_id', 'id');
    }

    public function projectManagers()
    {
        return $this->hasMany(ProjectManager::class, 'project_id', 'id')->where('is_sub_manager', '0');
    }

    public function managers(): HasMany
    {
        return $this->hasMany(ProjectManager::class, 'project_id', 'id');
    }

    public function runningMilestone()
    {
        return $this->belongsTo(Milestone::class, 'id', 'project_id')->where('status', '2');
    }

    public function Owner()
    {
        return $this->belongsTo(User::class, 'owner_id', 'id');
    }
}
