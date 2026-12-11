<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExpenseType extends Model
{
    use HasFactory;

    protected $table = 'expense_types';

    protected $fillable = [
        'name',
        'category_id',
        'status',
    ];

    public function Category()
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

    public function Expenses()
    {
        return $this->belongsToMany(Expense::class, 'type_id');
    }
}
