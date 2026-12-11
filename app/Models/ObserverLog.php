<?php

namespace App\Models;

use App\Enums\ObserverModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ObserverLog extends Model
{
    use HasFactory;

    protected $fillable = ['model_type', 'model_id', 'action', 'changes', 'user_id', 'ip_address'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    // Action:
    // 0 -> deleted
    // 1 -> created
    // 2 -> updated

    // Model types: in ObserveModel enum

    public function getModelNameAttribute(): ?string
    {
        if (! $this->model_type) {
            return null;
        }

        return ObserverModel::tryFrom((int) $this->model_type)?->label();
    }
}
