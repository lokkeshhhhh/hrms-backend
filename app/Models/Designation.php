<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Designation extends Model
{
    use HasFactory, HasPublicUuid, SoftDeletes;

    protected $table = 'designations';

    protected $fillable = [
        'name',
        'department_id',
        'sub_department_id',
        'level',
        'min_ctc',
        'max_ctc',
        'status',
        'order_id',
        'min_exp',
        'max_exp',
    ];

    protected $casts = [
        'status' => 'integer',
        'level' => 'integer',
        'min_ctc' => 'decimal:2',
        'max_ctc' => 'decimal:2',
        'min_exp' => 'integer',
        'max_exp' => 'integer',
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
