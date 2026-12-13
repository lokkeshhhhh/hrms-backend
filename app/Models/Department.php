<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use HasFactory, HasPublicUuid, SoftDeletes;

    protected $table = 'departments';

    protected $fillable = [
        'name',
        'code',
        'status',
    ];

    protected $casts = ['status' => 'integer'];

    protected $appends = ['label'];

    public function scopeActive(Builder $query): void
    {
        $query->where('status', 1);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    protected function code(): Attribute
    {
        return Attribute::set(fn (?string $value) => $value === null ? null : strtoupper(trim($value)));
    }

    protected function name(): Attribute
    {
        return Attribute::set(fn (string $value) => trim($value));
    }

    protected function label(): Attribute
    {
        return Attribute::get(fn () => $this->name);
    }

    public function scopeForListing(Builder $query): void
    {
        $query->orderBy('name')->orderBy('id');
    }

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
