<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NoticeConsent extends Model
{
    use HasFactory;

    protected $fillable = ['notice_id', 'user_id', 'ip', 'publish_expiry_date', 'skip_date'];

    protected $casts = [
        'skip_date' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function notice()
    {
        return $this->belongsTo(Notice::class);
    }
}
