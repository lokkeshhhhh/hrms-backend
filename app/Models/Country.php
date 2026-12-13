<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Country extends Model
{
    use HasFactory, HasPublicUuid, SoftDeletes;

    protected $table = 'countries';

    protected $fillable = [
        'iso',
        'iso3',
        'name',
        'nicename',
        'numcode',
        'phonecode',
        'currency_symbol',
        'currency_major_name',
        'currency_minor_name',
        'currency_code',
    ];
}
