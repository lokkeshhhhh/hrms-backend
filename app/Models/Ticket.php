<?php

namespace App\Models;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ticket extends Model
{
    use HasFactory;

    protected $table = 'tickets';

    protected $fillable = [
        'raised_by',
        'closed_by',
        'ticket_id',
        'department_id',
        'category_id',
        'event_date',
        'subject',
        'description',
        'file',
        'status',
        'ticket_slug',
        'assigned_to',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function category()
    {
        return $this->belongsTo(TicketCategory::class);
    }

    public function raisedBy()
    {
        return $this->belongsTo(User::class, 'raised_by', 'id');
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to', 'id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class, 'ticket_id', 'id');
    }

    public function ticketParticipantHistories(): HasMany
    {
        return $this->hasMany(TicketParticipantHistory::class);
    }

    public function latestTicketParticipantHistory(): HasOne
    {
        return $this->ticketParticipantHistories()->one()->ofMany(['id' => 'max'], function ($query) {
            $query->where('user_id', '=', auth()->user()->id);
        });
    }

    public function latestReply(): HasOne
    {
        return $this->hasOne(TicketReply::class, 'ticket_id', 'id')->latestOfMany();
    }
    // STATUS
    // 0 - Pending , 1 - In-Progress , 2 - Closed , 3 - Rejected , 4 - Cancelled.

    /**
     * Scope a query to only include new/pending tickets.
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', '0');
    }

    /**
     * Scope a query to only include in-progress tickets.
     */
    public function scopeInProgress(Builder $query): void
    {
        $query->where('status', '1');
    }

    /**
     * Scope a query to only include tickets raised by provided user_id.
     */
    public function scopeRaisedBy(Builder $query, string|int $userId): void
    {
        $query->where('raised_by', $userId);
    }
}
