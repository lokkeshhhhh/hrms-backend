<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Responses extends Model
{
    use HasFactory;

    protected $table = 'responses';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'linked_in_url',
        'resume',
        'portfolio',
        // 'current_in_hand',
        // 'expected_in_hand',
        'department_id',
        'sub_department_id',
        'designation_id',
        'job_vacancy_id',
        'employment_type',
        'skills',
        'jd_match',
        'status_id',
        'source_id',
        'special_remarks_id',
        'other_remarks',
        // 'applied_for',
        // 'type',
        // 'source',
        'portal_name_id',
        'additional_comment',
        'highest_qualification',
        'graduation_year',
        'portfolio_links',
        // 'status',
    ];

    public static $employmentTypes = [
        1 => 'Job (FTE)',
        2 => 'Internship/Training',
        3 => 'Contract/Freelance',
        4 => 'Consultant/Advisor/Expert',
    ];

    // * Attributes
    protected function name(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => ucwords(strtolower($value)),
        );
    }

    // * Relations
    public function hrResponse()
    {
        return $this->hasOne(HrResponse::class, 'job_response_id', 'id');
    }

    public function user()
    {
        return $this->hasOneThrough(User::class, HrResponse::class, 'job_response_id', 'id', 'id', 'refer_by');
    }

    public function skillResponse(): HasOne
    {
        return $this->hasOne(SkillResponse::class, 'job_response_id', 'id')->latestOfMany();
    }

    public function schedule()
    {
        return $this->belongsTo(ScheduledInterview::class);
    }

    public function remarks()
    {
        return $this->belongsTo(Dropdown::class, 'special_remarks_id', 'id');
    }

    public function interviews()
    {
        return $this->hasMany(ScheduledInterview::class, 'job_response_id', 'id');
    }

    public function Vacancy()
    {
        return $this->belongsTo(JobVacancyResponse::class, 'id', 'response_id');
    }

    public function skillResponses(): HasMany
    {
        return $this->hasMany(SkillResponse::class, 'job_response_id', 'id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Dropdown::class, 'status_id', 'id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Dropdown::class, 'source_id', 'id');
    }

    public function portalName(): BelongsTo
    {
        return $this->belongsTo(Dropdown::class, 'portal_name_id', 'id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function subDepartment(): BelongsTo
    {
        return $this->belongsTo(SubDepartment::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function jobVacancy(): BelongsTo
    {
        return $this->belongsTo(JobVacancy::class);
    }
}
