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

class SubDepartment extends Model
{
    use HasFactory, HasPublicUuid, SoftDeletes;

    protected $table = 'sub_departments';

    protected $fillable = ['department_id', 'name', 'status', 'code'];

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

    public function designations(): HasMany
    {
        return $this->hasMany(Designation::class);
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
        return $this->belongsTo(Department::class);
    }
}
