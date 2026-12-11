<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

class Client extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $guard = 'client';

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */
    protected $fillable = [
        'id',
        'company_id',
        'first_name',
        'last_name',
        'designation',
        'department',
        'dob',
        'city',
        'state',
        'country',
        'pri_email_id',
        'sec_email_id',
        'pri_country_code',
        'pri_phone_number',
        'sec_country_code',
        'sec_phone_number',
        'zipcode',
        'address_line1',
        'address_line2',
        'address_line3',
        'website_link',
        'time_zone',
        'other_links',
        'status,',
        'password',
        'role_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'config' => 'array',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function Role()
    {
        return $this->belongsTo(Role::class, 'role_id', 'id');
    }
}
