<?php

namespace App\Models;

use App\Enums\Employee\HeadquarterStatus;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Headquarter extends Model
{
    use HasFactory, HasPublicUuid, SoftDeletes;

    protected $table = 'headquarters';

    protected $fillable = [
        'name',
        'code',
        'status',
        'timezone',
        'capacity',
        'ip_address',
        'address',
        'latitude',
        'longitude',
    ];

    protected $casts = [
        'status' => HeadquarterStatus::class,
        'capacity' => 'integer',
        'address' => 'array',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    protected $appends = ['label', 'formatted_address'];

    protected function formattedAddress(): Attribute
    {
        return Attribute::get(function (): string {
            $address = $this->address ?? [];
            $fields = ['address_line_1', 'address_line_2', 'address_line_3', 'area', 'city', 'state', 'country', 'postal_code'];
            $parts = array_map(fn (string $field) => $address[$field] ?? null, $fields);

            return implode(', ', array_filter($parts, fn (?string $part) => $part !== null && $part !== ''));
        });
    }

    public function scopeWithOccupancy(Builder $query): void
    {
        $query->withCount([
            'primaryOnSiteEmployees as priEmployees',
            'priEmployee as wfhEmployees' => fn ($employees) => $employees->working()->where('is_wfh', true),
        ]);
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

    public function priEmployee(): HasMany
    {
        return $this->hasMany(Employee::class, 'primary_hq_id');
    }

    public function primaryOnSiteEmployees(): HasMany
    {
        return $this->priEmployee()->working()->where('is_wfh', false);
    }

    public function secEmployee(): HasMany
    {
        return $this->hasMany(Employee::class, 'secondary_hq_id');
    }

    public function keyEmployee(): HasMany
    {
        return $this->hasMany(HeadquarterKeyPerson::class, 'hq_id');
    }
}
