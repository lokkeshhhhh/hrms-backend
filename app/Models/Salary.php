<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Salary extends Model
{
    use HasFactory;

    protected $table = 'salaries';

    protected $fillable = [
        'employee_id',
        'monthly_deduction',
        'paid_leaves',
        'casual_leave',
        'working_days',
        'total_days',
        'other_amount',
        'remarks',
        'total_salary',
        'fixed_salary',
        'tds',
        'basic_salary',
        'pf_one',
        'pf_two',
        'statutory_fees',
        'cnps',
        'hra',
        'special_allowance',
        'cc_allowance',
        'incentives',
        'status',
        'is_fully_paid',
        'late_count',
        'unsanction_leave',
        'salary_date',
        'paid_holidays',
        'sandwitch_leave',
        'leave_deduction',
        'expense_amount',
        'esi_employee',
        'esi_employer',
        'bonus',
        'gratuity',
    ];

    protected $appends = ['salary_month'];

    // * status
    // 0 - Pending (default)
    // 1 - Paid
    // 2 - Hold
    // 3 - Approved

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function SalaryPayments(): HasMany
    {
        return $this->hasMany(SalaryPayment::class, 'salary_id', 'id');
    }

    public function getSalaryMonthAttribute()
    {
        if (! $this->salary_date) {
            return null;
        }

        $date = Carbon::parse($this->salary_date);

        if ($date->day < 16) {
            return $date->format('F y');
        }

        return $date->copy()->addMonth()->format('F y');
    }
}
