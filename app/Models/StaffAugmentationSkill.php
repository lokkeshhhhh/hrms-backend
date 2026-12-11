<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffAugmentationSkill extends Model
{
    use HasFactory;

    protected $table = 'staff_augmentation_skill';

    protected $fillable = [
        'staff_id',
        'skill_id',
    ];

    public function Skill()
    {
        return $this->belongsTo(Skill::class, 'skill_id', 'id');
    }

    public function Staff()
    {
        return $this->belongsTo(StaffAugmentation::class, 'staff_id', 'id');
    }
}
