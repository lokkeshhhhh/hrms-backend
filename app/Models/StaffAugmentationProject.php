<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffAugmentationProject extends Model
{
    use HasFactory;

    protected $table = 'staff_augmentation_projects';

    protected $fillable = [
        'staff_id',
        'name',
        'duration',
        'role',
        'responsibility',
    ];
}
