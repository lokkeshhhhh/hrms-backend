<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asset extends Model
{
    use HasFactory;

    protected $table = 'assets';

    protected $fillable = [
        'employee_id',
        'asset_stock_id',
        'is_recovered',
        'brand',
        'condition',
        'assigned_on',
        'recovered_on',
        'remarks',
        'status',

    ];

    // Condition
    //  0 -'damaged - not repairable',
    //  1 - 'damaged - repairable',
    //  2 - 'proper',
    //  3 - 'stolen'
    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    public function asset()
    {
        return $this->belongsTo(AssetStock::class, 'asset_stock_id', 'id');
    }

    public function assetStock(): BelongsTo
    {
        return $this->asset();
    }
}
