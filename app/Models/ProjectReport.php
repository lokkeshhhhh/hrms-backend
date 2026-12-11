<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectReport extends Model
{
    use HasFactory;

    protected $table = 'project_reports';

    protected $fillable = [
        'description',
        'generated_by',
        'project_id',
        'from_date',
        'to_date',
    ];

    public function generatedBy()
    {
        return $this->belongsTo(User::class, 'generated_by', 'id');
    }

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id', 'id');
    }
}
