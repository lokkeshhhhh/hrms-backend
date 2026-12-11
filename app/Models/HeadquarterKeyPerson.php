<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HeadquarterKeyPerson extends Model
{
    use HasFactory;

    protected $table = 'headquarter_key_persons';

    protected $fillable = [
        'hq_id',
        'name',
        'email',
        'country_code',
        'phone',
        'designation',
    ];

    public function headquarter()
    {
        return $this->belongsTo(Headquarter::class, 'hq_id', 'id');
    }
}
