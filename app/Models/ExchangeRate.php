<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExchangeRate extends Model
{
    use HasFactory;

    protected $table = 'exchange_rates';

    protected $fillable = [
        'currency_id',
        'currency_exchange_date',
        'exchange_rate',
    ];

    protected $casts = [
        'currency_exchange_date' => 'date:Y-m-d',
    ];

    /**
     * Returns parent Currency
     */
    public function Currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_id', 'id');
    }
}
