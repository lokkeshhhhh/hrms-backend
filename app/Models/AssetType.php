<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssetType extends Model
{
    use HasFactory;

    protected $table = 'asset_types';

    protected $fillable = [
        'category_id',
        'brand',
        'model',
        'worth',
        'configuration',
        'status',
        'is_consumable',
        'terms_and_condition',
    ];

    public function Category()
    {
        return $this->belongsTo(Dropdown::class, 'category_id', 'id');
    }

    public function totalStock()
    {
        return $this->hasMany(AssetStock::class, 'asset_type_id', 'id');
    }

    public function availableStock()
    {
        return $this->hasMany(AssetStock::class, 'asset_type_id', 'id')->whereNull('user_id')->where('is_damaged', '0');
    }

    public function damagedStock()
    {
        return $this->hasMany(AssetStock::class, 'asset_type_id', 'id')->where('is_damaged', '1');
    }
}
