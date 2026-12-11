<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CMS extends Model
{
    use HasFactory;

    protected $table = 'cms';

    protected $fillable = [
        'key',
        'value',
        'short_description',
        'slug',
        'department_id',
        'role',
        'visible_on',
        'status',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }
}
