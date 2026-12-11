<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectExpense extends Model
{
    use HasFactory;

    protected $table = 'project_expenses';

    protected $fillable = [
        'project_id',
        'date',
        'amount',
        'description',
        'type_id',
        'bill_to_client',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id', 'id');
    }

    public function dropdown()
    {
        return $this->belongsTo(Dropdown::class, 'type_id', 'id');
    }
}
