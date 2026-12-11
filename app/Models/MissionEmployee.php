<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MissionEmployee extends Model
{
    use HasFactory;

    protected $table = 'mission_employees';

    protected $fillable = [
        'mission_id',
        'user_id',
        'is_reviewer',
    ];

    public function employee()
    {
        return $this->hasOne(Employee::class, 'user_id', 'user_id');
    }

    public function mission()
    {
        return $this->belongsTo(Mission::class, 'mission_id', 'id');
    }
}
