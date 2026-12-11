<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KnowledgeBase extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'knowledge_bases';

    protected $fillable = [
        'department_id',
        'category_id',
        'level',
        'title',
        'link',
        'description',
        'approved_by',
        'created_by',
        'remarks',
        'is_outdated',
        'status',
        'deleted_at',
        'updated_by',
    ];

    public function category()
    {
        return $this->belongsTo(Skill::class, 'category_id', 'id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }
    // Beginner  = 0
    // Intermediate = 1
    // Expert = 2
}
