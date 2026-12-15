<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    use HasFactory, HasPublicUuid;

    protected $table = 'leave_types';

    protected $fillable = ['name', 'code', 'category', 'status'];

    protected $casts = ['status' => 'boolean'];
}
