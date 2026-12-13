<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HeadquarterKeyPerson extends Model
{
    use HasFactory, HasPublicUuid, SoftDeletes;

    protected $table = 'headquarter_key_persons';

    protected $fillable = [
        'hq_id',
        'name',
        'email',
        'country_code',
        'phone',
        'designation',
    ];

    protected $casts = ['country_code' => 'integer', 'phone' => 'string'];

    protected function email(): Attribute
    {
        return Attribute::set(fn (string $value) => strtolower(trim($value)));
    }

    public function headquarter(): BelongsTo
    {
        return $this->belongsTo(Headquarter::class, 'hq_id', 'id');
    }
}
