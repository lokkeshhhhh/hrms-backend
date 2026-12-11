<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkillResponse extends Model
{
    use HasFactory;

    protected $table = 'skill_responses';

    protected $fillable = [
        'job_response_id',
        // 'interview_type',
        'scheduled_interview_id',
        'skill_level',
        'communication_level',
        'must_have_skills',
        'good_to_have_skills',
        'interpersonal_skills',
        'projects',
        // 'old_skill_level',
        'experience',
        'salary_justification',
        'demanded_salary',
        'remarks',
        'attitude',
        'status',
        'eligible_designation',
        'justified_salary',
    ];

    public static $skillLevels = [
        1 => 'Beginner',
        2 => 'Intermediate',
        3 => 'Advanced',
        4 => 'Expert',
    ];

    protected $casts = [
        'projects' => 'array',
    ];

    public function response()
    {
        return $this->belongsTo(Responses::class, 'job_response_id');
    }

    public function designation()
    {
        return $this->belongsTo(Designation::class, 'eligible_designation', 'id');
    }

    public function scheduledInterview(): BelongsTo
    {
        return $this->belongsTo(ScheduledInterview::class, 'scheduled_interview_id', 'id');
    }
}
