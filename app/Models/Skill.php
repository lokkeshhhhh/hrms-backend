<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Skill extends Model
{
    use HasFactory;

    protected $table = 'skills';

    protected $fillable = [
        'name',
        'type',
        'department',
        'sub_department',
        'image',
        'status',
        'is_verified',
        'type',
    ];

    public static $types = [
        1 => 'Must have',
        2 => 'Good to have',
    ];

    protected $casts = [
        'status' => 'boolean',
        'is_verified' => 'boolean',
    ];

    public function Department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department', 'id');
    }

    public function subDepartment(): BelongsTo
    {
        return $this->belongsTo(SubDepartment::class, 'sub_department', 'id');
    }
}
