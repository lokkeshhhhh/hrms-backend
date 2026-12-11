<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimelogActionRemark extends Model
{
    use HasFactory;

    protected $table = 'timelog_action_remarks';

    protected $fillable = [
        'timelog_id',
        'action_by',
    ];

    public function actionBy()
    {
        return $this->belongsTo(User::class, 'action_by', 'id');
    }

    public function timelog()
    {
        return $this->belongsTo(Timelog::class, 'timelog_id', 'id');
    }
}
