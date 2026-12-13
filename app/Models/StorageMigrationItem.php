<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class StorageMigrationItem extends Model
{
    use HasPublicUuid;

    protected $hidden = ['source_id', 'managed_file_id', 'storage_migration_id', 'path', 'sha256'];

    protected $casts = ['transferred_at' => 'datetime', 'cleaned_at' => 'datetime'];

    public function source(): BelongsTo
    {
        return $this->belongsTo(StorageConnection::class, 'source_id');
    }
}
