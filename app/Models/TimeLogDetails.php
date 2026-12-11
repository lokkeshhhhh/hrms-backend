<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimeLogDetails extends Model
{
    use HasFactory;

    protected $table = 'timelog_details';

    protected $fillable = [
        'user_id',
        'date',
        'total_duration',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
