<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'supplier_id',
        'email',
        'pri_country_code',
        'pri_phone_number',
        'sec_country_code',
        'sec_phone_number',
        'gst_number',
        'address',
        'zip_code',
        'city',
        'state',
        'country',
        'status',
        'industry_id',
    ];

    public function industryType()
    {
        return $this->belongsTo(IndustryType::class, 'industry_id', 'id');
    }
}
