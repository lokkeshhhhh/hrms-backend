<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class WorkflowVersion extends Model
{
    use HasPublicUuid;

    public const UPDATED_AT = null;

    protected $hidden = ['workflow_id', 'published_by'];

    protected $casts = ['definition' => 'array'];

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
