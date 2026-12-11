<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobVacancyResponse extends Model
{
    use HasFactory;

    protected $table = 'job_vacancy_responses';

    protected $fillable = [
        'response_id',
        'vacancy_id',
        'status',
        'round',
    ];

    public function Response()
    {
        return $this->belongsTo(Responses::class, 'response_id', 'id');
    }

    public function Vacancy()
    {
        return $this->belongsTo(JobVacancy::class, 'vacancy_id', 'id');
    }
}
