<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssetRepairExpense extends Model
{
    use HasFactory;

    protected $table = 'asset_repair_expenses';

    protected $fillable = [
        'asset_id',
        'user_id',
        'amount',
        'employee_share_percent',
        'employee_share_amount',
        'remarks',
    ];

    public function User()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function Asset()
    {
        return $this->belongsTo(Asset::class, 'asset_id', 'id');
    }
}
