<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectManager extends Model
{
    use HasFactory;

    protected $table = 'project_managers';

    protected $fillable = [
        'project_id',
        'manager_id',
        'is_sub_manager',
    ];

    public function User()
    {
        return $this->belongsTo(User::class, 'manager_id', 'id')->select('id', 'email', 'name');
    }

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id', 'id')->select('id', 'name', 'status', 'is_completed');
    }

    public function projectWithReview()
    {
        return $this->belongsTo(Project::class, 'project_id', 'id')->where('status', '1')->where('is_completed', '0')->where('review_day', Carbon::now()->format('l'));
    }
}
