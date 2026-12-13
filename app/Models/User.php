<?php

namespace App\Models;

use App\Enums\Employee\EmployeeStatus;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasPublicUuid, HasRoles, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */
    protected $fillable = [
        'id',
        'name',
        'email',
        'status',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'config',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'config' => 'array',
        'status' => 'boolean',
    ];

    public function canAccessHrms(): bool
    {
        if (! $this->status || $this->trashed()) {
            return false;
        }

        // A deleted employee still owns the account and must pass the access check.
        $employee = $this->employee()->withTrashed()->first(['id', 'status', 'last_working_date', 'deleted_at']);

        return $employee === null || (! $employee->trashed()
            && in_array($employee->status, EmployeeStatus::working(), true)
            && (! $employee->last_working_date || $employee->last_working_date >= today()->toDateString()));
    }

    // * Relations
    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    public function employeeDetail()
    {
        return $this->hasOne(Employee::class, 'user_id', 'id');
    }

    public function replyBy()
    {
        return $this->belongsTo(TicketReply::class, 'reply_by', 'id');
    }

    public function contributions()
    {
        return $this->hasMany(KnowledgeBase::class, 'created_by', 'id');
    }

    public function ticketParticipantHistories(): HasMany
    {
        return $this->hasMany(TicketParticipantHistory::class);
    }

    public function latestTicketParticipantHistory(): HasOne
    {
        return $this->ticketParticipantHistories()->one()->ofMany(['id' => 'max', 'action' => 'max']);
    }

    public function timelogActionRemarks()
    {
        return $this->hasMany(TimelogActionRemark::class);
    }

    // * Scopes
    /**
     * Scope a query to only include popular users.
     */
    protected function scopeActive(Builder $query): void
    {
        $query->where('status', true);
    }
}
