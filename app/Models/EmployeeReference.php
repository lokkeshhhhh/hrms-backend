<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeReference extends Model
{
    use HasFactory;

    protected $table = 'employee_references';

    protected $fillable = [
        'employee_id',
        'name',
        'phone',
        'email',
        'designation',
        'organization',
        'is_verified',
    ];

    /*
        * is_verified values
        null => Default
        true/1 => Verified
        false/0 => Verification Failed
     */

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }
}
