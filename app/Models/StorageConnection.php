<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

final class StorageConnection extends Model
{
    use HasPublicUuid;

    protected $fillable = ['name', 'provider', 'bucket', 'region', 'prefix', 'credentials'];

    protected $hidden = ['credentials'];

    protected $casts = [
        'credentials' => 'encrypted:array',
        'active' => 'boolean',
        'tested_at' => 'datetime',
        'test_passed' => 'boolean',
    ];

    public function toArray(): array
    {
        return parent::toArray() + ['authentication' => $this->provider === 's3' ? ($this->credentials === null ? 'iam_role' : 'access_key') : null];
    }
}
