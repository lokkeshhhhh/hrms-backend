<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class POA extends Model
{
    use HasFactory;

    public $table = 'p_o_a_s';

    public $fillable = [
        'project_id',
        'user_id',
        'description',
        'week',
    ];

    public function User()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function Project()
    {
        return $this->belongsTo(Project::class, 'project_id', 'id');
    }

    public function InProgressItem()
    {
        return $this->hasMany(POAItem::class, 'poa_id', 'id')->where('status', '0');
    }

    public function rejectedItem()
    {
        return $this->hasMany(POAItem::class, 'poa_id', 'id')->where('status', '2');
    }

    public function approvedItem()
    {
        return $this->hasMany(POAItem::class, 'poa_id', 'id')->where('status', '1');
    }

    public function POAItems()
    {
        return $this->hasMany(POAItem::class, 'poa_id', 'id');
    }
}
