<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalaryBifurcation extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'salary_bifurcation_master_id',
        'ctc',
        'fixed_salary',
        'gross_salary',
        'basic_salary',
        'pf_one_percentage',
        'pf_two_percentage',
        'pf_one',
        'pf_two',
        'statutory_fees',
        'cnps',
        'hra',
        'special_allowance',
        'cc_allowance',
        'tds_percentage',
        'esi_employee',
        'esi_employer',
        'bonus',
        'gratuity',
        'valid_from',
        'valid_to',
    ];

    protected $table = 'salary_bifurcations';

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function master()
    {
        return $this->belongsTo(SalaryBifurcationMaster::class, 'salary_bifurcation_master_id');
    }
}
