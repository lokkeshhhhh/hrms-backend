<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class POAItem extends Model
{
    // status = 0 => 'In-Progress', 1 => 'Approved', 2 => 'Rejected'

    use HasFactory;

    protected $table = 'p_o_a_items';

    protected $fillable = [
        'poa_id',
        'sub_task_id',
        'allocated_hours',
        'complete_today',
        'remarks',
        'status',
    ];

    public function subTask()
    {
        return $this->belongsTo(TaskEmployee::class, 'sub_task_id', 'id');
    }
}
