<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssetStock extends Model
{
    use HasFactory;

    protected $table = 'asset_stocks';

    protected $fillable = [
        'asset_type_id',
        'serial_number',
        'asset_code',
        'remarks',
        'is_damaged',
        'user_id',
    ];

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function assetType()
    {
        return $this->belongsTo(AssetType::class, 'asset_type_id', 'id');
    }

    public function Asset()
    {
        return $this->belongsTo(Asset::class, 'id', 'asset_stock_id');
    }
}
