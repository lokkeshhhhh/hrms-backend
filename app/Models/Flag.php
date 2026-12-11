<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Flag extends Model
{
    use HasFactory;

    protected $table = 'flags';

    protected $fillable = [
        'user_id',
        'date',
        'project_id',
        'flag_id',
        'reason_id',
        'remarks',
        'assigned_by',
        'mission_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function flag()
    {
        return $this->belongsTo(Dropdown::class, 'flag_id', 'id');
    }

    public function reason()
    {
        return $this->belongsTo(Dropdown::class, 'reason_id', 'id');
    }

    public function mission()
    {
        return $this->belongsTo(Mission::class, 'mission_id', 'id');
    }
}
