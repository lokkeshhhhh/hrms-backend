<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryPayment extends Model
{
    use HasFactory;

    protected $table = 'salary_payments';

    protected $fillable = [
        'salary_id',
        'bank_id',
        'paid_amount',
        'remarks',
        'payment_date',
    ];

    public function Salary(): BelongsTo
    {
        return $this->belongsTo(Salary::class, 'salary_id', 'id');
    }

    public function Bank(): BelongsTo
    {
        return $this->belongsTo(Dropdown::class, 'bank_id', 'id');
    }
}
