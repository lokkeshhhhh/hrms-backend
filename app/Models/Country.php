<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    use HasFactory;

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
