<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Job extends Model
{
    use HasFactory;

    protected $tables = 'jobs';

    protected $fillable = [
        'department_id',
        'sub_department_id',
        'designation_id',
        'title',
        'slug',
        'min_experience',
        'max_experience',
        'description',
        'responsibilities',
        'must_have_skills',
        'good_to_have_skills',
        'interpersonal_skills',
        'status',
        'approval_status',
    ];

    protected $casts = [
        'approval_status' => 'boolean',
    ];

    protected $appends = [
        'position_title',
    ];

    protected function positionTitle(): Attribute
    {
        return Attribute::make(
            get: function () {
                $title = $this->title;
                if (! is_null($this->designation_id)) {
                    $this->load('designation:id,name');
                    $title = $this->designation->name.($this->title ? (' - '.$this->title) : '');
                }

                return $title;
            }
        );
    }

    public function openVacancy()
    {
        return $this->hasMany(JobVacancy::class, 'job_id', 'id')->where('closed_on', null);
    }

    public function vacancies(): HasMany
    {
        return $this->hasMany(JobVacancy::class, 'job_id', 'id');
    }

    public function Vacancy()
    {
        return $this->belongsTo(JobVacancy::class, 'id', 'job_id')->where('closed_on', null);
    }

    public function jobApprovalLogs(): HasMany
    {
        return $this->hasMany(JobApprovalLog::class);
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
}
