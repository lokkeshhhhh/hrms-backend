<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Referral extends Model
{
    use HasFactory;

    protected $table = 'referrals';

    protected $fillable = [
        'referral_by',
        'type',
        'name',
        'phone',
        'email',
        'remarks',
        'contacted',
        'incentive',
        'status',
    ];

    // type = [
    //     0 = Bussiness,
    //     1 = Employee,
    //     2 = Intern
    // ]
    // Status = [
    //     0 = Pending,
    //     1 = Approved,
    //     2 = Rejected
    // ]
    public function referredBy()
    {
        return $this->belongsTo(User::class, 'referral_by', 'id');
    }
}
