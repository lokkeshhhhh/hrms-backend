<?php

namespace App\Models;

use App\Support\WorkDuration;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    protected $table = 'attendances';

    protected $appends = ['duration_seconds'];

    protected $fillable = [
        'user_id',
        'ip_address',
        'working_from',
        'clock_in_time',
        'clock_out_time',
        'working_from',
        'clock_in_ip_address',
        'clock_out_ip_address',
        'clock_in_location',
        'clock_out_location',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->select('id', 'name');
    }

    protected function durationSeconds(): Attribute
    {
        return Attribute::get(
            fn () => WorkDuration::seconds($this->clock_in_time, $this->clock_out_time),
        );
    }
}
