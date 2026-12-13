<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class StorageMigration extends Model
{
    use HasPublicUuid;

    protected $hidden = ['destination_id', 'started_by'];

    protected $casts = ['finished_at' => 'datetime'];

    public function destination(): BelongsTo
    {
        return $this->belongsTo(StorageConnection::class, 'destination_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StorageMigrationItem::class);
    }
}
