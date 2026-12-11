<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExpenseCategory extends Model
{
    use HasFactory;

    protected $table = 'expense_categories';

    protected $fillable = [
        'name',
        'category_id',
        'abbr',
    ];

    public function Types()
    {
        return $this->belongsTo(ExpenseType::class, 'id', 'category_id');
    }
}
