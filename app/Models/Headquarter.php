<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Headquarter extends Model
{
    use HasFactory;

    protected $table = 'headquarters';

    protected $fillable = [
        'name',
        'capacity',
        'ipv4',
        'address_line_1',
        'address_line_2',
        'pin',
        'area',
        'city',
        'state',
        'country',
        'latitude',
        'longitude',
    ];

    protected $casts = ['capacity' => 'integer', 'pin' => 'integer'];

    protected $appends = ['label', 'formatted_address'];

    protected function formattedAddress(): Attribute
    {
        return Attribute::get(fn () => implode(', ', array_filter([
            $this->address_line_1, $this->address_line_2, $this->area,
            $this->city, $this->state, $this->country, $this->pin,
        ])));
    }

    public function scopeWithOccupancy(Builder $query): void
    {
        $query->withCount([
            'primaryOnSiteEmployees as priEmployees',
            'priEmployee as wfhEmployees' => fn ($employees) => $employees->working()->where('is_wfh', 1),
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
        return $this->hasMany(Employee::class, 'pri_hq_id');
    }

    public function primaryOnSiteEmployees(): HasMany
    {
        return $this->priEmployee()->working()->where('is_wfh', 0);
    }

    public function secEmployee(): HasMany
    {
        return $this->hasMany(Employee::class, 'sec_hq_id');
    }

    public function keyEmployee(): HasMany
    {
        return $this->hasMany(HeadquarterKeyPerson::class, 'hq_id');
    }
}
