<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeKpiReport extends Model
{
    use HasFactory;

    protected $table = 'employee_kpi_reports';

    protected $fillable = [
        'assigned_kpi_id',
        'user_id',
        'kpi_id',
        'value',
    ];

    public function kpi()
    {
        return $this->belongsTo(KPI::class, 'kpi_id', 'id');
    }
}
