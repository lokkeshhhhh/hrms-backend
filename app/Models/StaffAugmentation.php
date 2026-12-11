<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffAugmentation extends Model
{
    use HasFactory;

    protected $table = 'staff_augmentation';

    protected $fillable = [
        'name',
        'email',
        'country_code',
        'phone',
        'linkedin',
        'department_id',
        'designation_id',
        'image',
        'industries',
        'profile_summary',
        'total_experience',
        'relevant_experience',
        'address_line1',
        'address_line2',
        'address_line3',
        'city',
        'state',
        'country',
        'interpersonal_skills',
    ];

    public function Department()
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }

    public function Designation()
    {
        return $this->belongsTo(Designation::class, 'designation_id', 'id');
    }
}
