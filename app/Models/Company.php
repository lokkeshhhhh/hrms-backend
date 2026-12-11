<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $table = 'companies';

    protected $fillable = [
        'company_id',
        'company_name',
        'industry_id',
        'city',
        'state',
        'country',
        'tax_number',
        'email_id',
        'country_code',
        'phone_number',
        'zipcode',
        'address_line1',
        'address_line2',
        'address_line3',
        'website_link',
        'other_links',
        'referral_by',
        'joining_date',
        'references',
        'feedback',
        'status',
        'currency',
        'support_phone',
        'support_email',
    ];

    public function client()
    {
        return $this->hasMany(Client::class, 'company_id', 'id')->orderBy('first_name', 'asc');
    }

    public function industry()
    {
        return $this->belongsTo(IndustryType::class);
    }
}
