<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class TaskEmployee extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'task_employees';

    protected $fillable = [
        'task_id',
        'user_id',
        'details',
        'deadline',
        'estimated_hours',
        'status',
        'task_completion_date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function task()
    {
        return $this->belongsTo(Task::class, 'task_id', 'id');
    }

    public function timelogs()
    {
        return $this->hasMany(Timelog::class, 'sub_task_id', 'id');
    }

    public function PoaItem(): HasOne
    {
        return $this->hasOne(POAItem::class, 'sub_task_id', 'id')
            ->where('status', '0')
            ->whereBetween('created_at', [Carbon::today()->startOfDay(), Carbon::today()->endOfDay()]);
    }
}
