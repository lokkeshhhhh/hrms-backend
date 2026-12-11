<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ScheduledInterview extends Model
{
    use HasFactory;

    protected $table = 'scheduled_interviews';

    protected $fillable = [
        'job_response_id',
        'employee_id',
        'interview_type',
        'type',
        'date',
        'time',
        'can_fill_additional_input',
        'link',
        'status',
        'remarks',
        'count',
        'round',
        'skill_interviews_status',
        'reason_id',
    ];

    /*
    * Status
    0 - Cancelled
    1 - Scheduled
    2 - Interviewed
    */

    protected $casts = [
        'can_fill_additional_input' => 'boolean',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function response()
    {
        return $this->belongsTo(Responses::class, 'job_response_id', 'id');
    }

    public function skillResponse()
    {
        return $this->belongsTo(SkillResponse::class, 'job_response_id', 'id');
    }

    public function interviewResponse(): HasOne
    {
        return $this->hasOne(SkillResponse::class, 'scheduled_interview_id', 'id');
    }

    public function RejectionReason(): BelongsTo
    {
        return $this->belongsTo(Dropdown::class, 'reason_id', 'id');
    }
}
