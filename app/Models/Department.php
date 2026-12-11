<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    use HasFactory;

    protected $table = 'departments';

    protected $fillable = [
        'name',
        'code',
        'status',
    ];

    public function Tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'department_id', 'id');
    }

    public function subDepartments(): HasMany
    {
        return $this->hasMany(SubDepartment::class, 'department_id', 'id');
    }

    public function designations(): HasMany
    {
        return $this->hasMany(Designation::class, 'department_id', 'id');
    }

    public function ticketCategories(): HasMany
    {
        return $this->hasMany(TicketCategory::class, 'department_id', 'id');
    }
}
