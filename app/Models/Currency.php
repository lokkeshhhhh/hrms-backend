<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Currency extends Model
{
    use HasFactory;

    protected $table = 'currencies';

    protected $fillable = [
        'currency',
    ];

    protected function currency(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => strtoupper($value),
            set: fn (string $value) => strtoupper($value),
        );
    }

    protected $appends = ['currency'];

    /**
     * Returns child ExchangeRates
     */
    public function ExchangeRates(): HasMany
    {
        return $this->hasMany(ExchangeRate::class, 'currency_id', 'id');
    }
}
