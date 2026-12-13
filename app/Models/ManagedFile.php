<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ManagedFile extends Model
{
    use HasPublicUuid;

    protected $fillable = [
        'storage_connection_id', 'path', 'original_filename', 'mime_type', 'size_bytes', 'sha256', 'availability', 'uploaded_by',
    ];

    protected $hidden = ['storage_connection_id', 'path', 'uploaded_by'];

    protected $casts = ['size_bytes' => 'integer'];

    public function connectionRecord(): BelongsTo
    {
        return $this->belongsTo(StorageConnection::class, 'storage_connection_id');
    }
}
