<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Designation extends Model
{
    use HasFactory;

    protected $table = 'designations';

    protected $fillable = [
        'name',
        'department_id',
        'sub_department_id',
        'level',
        'threshold_high_salary',
        'threshold_low_salary',
        'status',
        'order_id',
        'range_start',
        'range_end',
    ];

    protected $casts = [
        'status' => 'integer',
        'level' => 'integer',
        'range_start' => 'integer',
        'range_end' => 'integer',
        'threshold_high_salary' => 'decimal:2',
        'threshold_low_salary' => 'decimal:2',
    ];

    protected $appends = ['label'];

    public function scopeActive(Builder $query): void
    {
        $query->where('status', 1);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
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

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Dropdown::class, 'order_id', 'id');
    }

    public function subDepartment(): BelongsTo
    {
        return $this->belongsTo(SubDepartment::class, 'sub_department_id', 'id');
    }
}
