<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mission extends Model
{
    use HasFactory;

    protected $table = 'missions';

    protected $fillable = [
        'name',
        'date',
        'time',
        'project_id',
        'mission_type_id',
        'description',
        'status',
        'leader_id',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function type()
    {
        return $this->belongsTo(Dropdown::class, 'mission_type_id', 'id');
    }

    public function leader()
    {
        return $this->belongsTo(User::class, 'leader_id', 'id');
    }

    public function MissionEmployees(): HasMany
    {
        return $this->hasMany(MissionEmployee::class, 'mission_id', 'id');
    }
}
