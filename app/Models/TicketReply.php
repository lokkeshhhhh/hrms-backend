<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketReply extends Model
{
    use HasFactory;

    protected $table = 'ticket_replies';

    protected $fillable = [
        'reply_by',
        'ticket_id',
        'ticket_participant_history_id',
        'is_requester_visible',
        'message',
        'file',
    ];

    protected $casts = [
        'is_requester_visible' => 'boolean',
    ];

    public function replyBy()
    {
        return $this->belongsTo(User::class, 'reply_by', 'id');
    }

    public function ticket()
    {
        return $this->belongsTo(Ticket::class, 'ticket_id', 'id');
    }

    public function ticketParticipantHistory(): BelongsTo
    {
        return $this->belongsTo(TicketParticipantHistory::class);
    }
}
