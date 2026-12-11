<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory;

    protected $table = 'expenses';

    protected $fillable = [
        'employee_user_id',
        'type_id',
        'amount',
        'date',
        'bill',
        'description',
        'status',
        'authorised_by',
        'payment_date',
        'payment_mode',
        'po_id',
        'supplier_id',
        'only_admin',
        'not_claimable',
        'project_id',
    ];

    // Status
    // 3 - Rejected
    // 2 - Paid
    // 1 - Approved
    // 0 - Pending

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_user_id', 'user_id');
    }

    public function expenseType()
    {
        return $this->belongsTo(ExpenseType::class, 'type_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'authorised_by', 'id');
    }

    public function expenseTypes()
    {
        return $this->hasMany(ExpenseType::class, 'id', 'type_id');
    }

    public function Types()
    {
        return $this->belongsTo(ExpenseType::class, 'type_id', 'id');
    }

    public function Supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'id');
    }

    public function Project()
    {
        return $this->belongsTo(Project::class, 'project_id', 'id');
    }
}
