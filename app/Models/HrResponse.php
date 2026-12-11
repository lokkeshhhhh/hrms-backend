<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrResponse extends Model
{
    use HasFactory;

    protected $table = 'hr_responses';

    protected $fillable =
        [
            'job_response_id',
            'refer_by',
            'experience',
            'current_location',
            'home_location',
            'ready_to_relocate',
            'employment_status',
            'job_change_reason_id',
            'current_ctc',
            'current_in_hand',
            'expected_min_in_hand',
            'expected_max_in_hand',
            'lead_status_id',
            'experience_remarks',
            'reason',
            'notice_period',
            'availability',
            'lead_status',
            'remarks',
            'total_experience',
            'communication_skills',
            'current_company',
            'current_designation',
            'previous_company',
            'offer_in_hand',
            'reason_for_job_change',
            'expected_ctc',
        ];

    protected $casts = [
        'availability' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'refer_by');
    }

    public function response()
    {
        return $this->belongsTo(Responses::class, 'job_response_id');
    }

    public function leadStatus(): BelongsTo
    {
        return $this->belongsTo(Dropdown::class, 'lead_status_id', 'id');
    }

    public function jobChangeReason(): BelongsTo
    {
        return $this->belongsTo(Dropdown::class, 'job_change_reason_id', 'id');
    }
}
