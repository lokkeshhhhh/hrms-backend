<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Headquarter extends Model
{
    use HasFactory;

    protected $table = 'headquarters';

    protected $fillable = [
        'name',
        'capacity',
        'ipv4',
        'address_line_1',
        'address_line_2',
        'pin',
        'area',
        'city',
        'state',
        'country',
        'latitude',
        'longitude',
    ];

    public function priEmployee()
    {
        return $this->hasMany(Employee::class, 'pri_hq_id');
    }

    public function secEmployee()
    {
        return $this->hasMany(Employee::class, 'sec_hq_id');
    }

    public function keyEmployee()
    {
        return $this->hasMany(HeadquarterKeyPerson::class, 'hq_id');
    }
}
