<?php

namespace App\Models;

use App\Enums\Leaves\HolidayAudience;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    use HasFactory, HasPublicUuid;

    protected $table = 'holidays';

    protected $fillable = [
        'occasion',
        'date',
        'is_discretionary',
        'applicable_to',
    ];

    protected $casts = [
        'applicable_to' => 'integer',
        'is_discretionary' => 'boolean',
    ];

    // * Scopes
    public function scopeForEmployee(Builder $query): void
    {
        $query->where('applicable_to', HolidayAudience::Employee->value);
    }

    public function scopeForClient($query): void
    {
        $query->where('applicable_to', HolidayAudience::Client->value);
    }

    public function scopeDiscretionary(Builder $query): void
    {
        $query->where('is_discretionary', true);
    }

    public function scopeNonDiscretionary(Builder $query): void
    {
        $query->where('is_discretionary', false);
    }

    public function scopeFuture(Builder $query): void
    {
        $query->where('date', '>', date('Y-m-d'));
    }
}
