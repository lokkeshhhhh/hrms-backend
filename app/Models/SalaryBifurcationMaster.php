<?php

namespace App\Models;

use App\Enums\Employee\EmploymentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalaryBifurcationMaster extends Model
{
    use HasFactory;

    public const PF_TYPE_DEFAULT = 1;

    public const PF_TYPE_PERCENTAGE = 2;

    public const PF_TYPE_OPT_OUT = 3;

    protected $table = 'salary_bifurcation_masters';

    protected $fillable = [
        'name',
        'employment_type',
        'tds_percentage',
        'tds_section',
        'basic_percentage',
        'pf_type',
        'pf_percentage',
        'cnps_percentage',
        'is_esic_not_applicable',
    ];

    protected $casts = [
        'employment_type' => EmploymentType::class,
        'pf_type' => 'integer',
    ];

    public function salaryBifurcations()
    {
        return $this->hasMany(SalaryBifurcation::class, 'salary_bifurcation_master_id');
    }
}
