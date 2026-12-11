<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobVacancy extends Model
{
    use HasFactory;

    protected $table = 'job_vacancies';

    protected $fillable = [
        'job_id',
        'vacancy',
        'location',
        'job_engagement_type_id',
        'types',
        'opened_on',
        'closed_on',
        'min_ctc',
        'max_ctc',
        'type',
        'deadline',
        'is_critical',
    ];

    public static $types = [
        1 => 'On-Site',
        2 => 'Remote',
        3 => 'Hybrid',
    ];

    // * Attributes
    protected function ctc(): Attribute
    {
        return Attribute::make(
            get: fn () => ($this->min_ctc ?? 'N/A').' - '.($this->max_ctc ?? 'N/A'),
        );
    }

    // * Relations
    public function Job()
    {
        return $this->belongsTo(Job::class, 'job_id', 'id');
    }

    public function Responses()
    {
        return $this->hasMany(JobVacancyResponse::class, 'vacancy_id', 'id');
    }

    public function OnHoldResponses()
    {
        return $this->hasMany(JobVacancyResponse::class, 'vacancy_id', 'id')->where('status', 'on hold');
    }

    public function HiredResponses()
    {
        return $this->hasMany(JobVacancyResponse::class, 'vacancy_id', 'id')->where('status', 'hired');
    }

    // TODO: Link to Scheduled Interview instead of JobVacancyResponse.
    public function Interviewed()
    {
        return $this->hasMany(JobVacancyResponse::class, 'vacancy_id', 'id')->where('round', '!=', null);
    }

    public function jobEngagement(): BelongsTo
    {
        return $this->belongsTo(Dropdown::class, 'job_engagement_type_id', 'id');
    }

    // TODO: Replace with existing relations later on.
    // New Response relations
    public function allResponses(): HasMany
    {
        return $this->hasMany(Responses::class);
    }

    public function responsesOnHold(): HasMany
    {
        return $this->allResponses()->where('status_id', config('variable.response_status_on_hold_id'));
    }

    public function responsesHired(): HasMany
    {
        return $this->allResponses()->where('status_id', config('variable.response_status_hired_id'));
    }
}
