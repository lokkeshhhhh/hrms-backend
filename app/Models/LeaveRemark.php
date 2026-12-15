<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRemark extends Model
{
    use HasFactory, HasPublicUuid;

    protected $table = 'leave_remarks';

    protected $fillable = [
        'leave_id',
        'remarks',
        'given_by',
        'action',
    ];

    public function Leave(): BelongsTo
    {
        return $this->belongsTo(Leave::class, 'leave_id', 'id');
    }

    public function User(): BelongsTo
    {
        return $this->belongsTo(User::class, 'given_by',
            'action', 'id');
    }
}
