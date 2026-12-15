<?php

namespace App\Models;

use App\Enums\Leaves\LeaveDuration;
use App\Enums\Leaves\LeaveStatus;
use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Leave extends Model
{
    use HasFactory, HasPublicUuid;

    protected $table = 'leaves';

    protected $guarded = ['id', 'uuid'];

    protected $hidden = ['submission_hash'];

    protected $casts = [
        'is_sanctioned' => 'boolean',
        'is_info_requested' => 'boolean',
        'is_emergency' => 'boolean',
        'is_sandwich' => 'boolean',
        'cancellation_requested' => 'boolean',
    ];

    public function statusValue(): LeaveStatus
    {
        return LeaveStatus::from((int) $this->status);
    }

    public function quotaDays(): float
    {
        return $this->leavePolicyRule?->requires_quota ? (float) $this->quantity : 0;
    }

    public function requiresSanction(): bool
    {
        return (bool) $this->leavePolicyRule?->requires_sanction;
    }

    public function leavePolicyRule(): BelongsTo
    {
        return $this->belongsTo(LeavePolicyRule::class);
    }

    public function leaveYear(): BelongsTo
    {
        return $this->belongsTo(LeaveYear::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(LeaveApproval::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(LeaveAttachment::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function AssignedManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to', 'id');
    }

    public function LeaveApproval(): HasOne
    {
        return $this->hasOne(LeaveApproval::class, 'leave_id', 'id')->latestOfMany();
    }

    public function Remarks(): HasMany
    {
        return $this->hasMany(LeaveRemark::class, 'leave_id', 'id');
    }

    public function LatestRemark(): HasOne
    {
        return $this->hasOne(LeaveRemark::class, 'leave_id', 'id')->latestOfMany();
    }

    /**
     * Scope a query to only include leaves assigned to authenticated user id, or where assigned_to property is null.
     */
    public function scopeAssignedTo(Builder $query, int $authID): void
    {
        $query->where(function (Builder $query) use ($authID) {
            $query->where('assigned_to', $authID)->orWhereNull('assigned_to');
        });
    }

    /**
     * Scope a query to only include leaves for which further information has been requested.
     */
    public function scopeInfoRequested(Builder $query): void
    {
        $query->where('is_info_requested', true);
    }

    /**
     * Scope a query to only include leaves for which further information has NOT been requested.
     */
    public function scopeNoInfoRequested(Builder $query): void
    {
        $query->where('is_info_requested', false);
    }

    // Local scopes for all applicable leave status.

    /**
     * Scope a query to only include rejected leaves.
     */
    public function scopeRejected(Builder $query): void
    {
        $query->where('status', LeaveStatus::Rejected->value);
    }

    /**
     * Scope a query to only include approved leaves.
     */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', LeaveStatus::Approved->value);
    }

    /**
     * Scope a query to only include pending leaves.
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', LeaveStatus::Pending->value);
    }

    /**
     * Scope a query to only include cancelled leaves.
     */
    public function scopeCancelled(Builder $query): void
    {
        $query->where('status', LeaveStatus::Cancelled->value);
    }

    /**
     * Scope a query to only include half day leaves.
     */
    public function scopeHalfDay(Builder $query): void
    {
        $query->whereIn('duration', [LeaveDuration::FirstHalf->value, LeaveDuration::SecondHalf->value]);
    }

    /**
     * Scope a query to only include leaves of given type.
     */
    public function scopeOfType(Builder $query, int|array|null $leaveTypeId): void
    {
        if (is_array($leaveTypeId)) {
            $query->whereIn('leave_type_id', $leaveTypeId);
        } else {
            $query->where('leave_type_id', $leaveTypeId);
        }
    }

    /**
     * Scope a query to only include leaves of given employee ID.
     */
    public function scopeOf(Builder $query, int $employeeId): void
    {
        $query->where('employee_id', $employeeId);
    }

    /**
     * Scope a query to only include sanctioned leaves.
     */
    public function scopeSanctioned(Builder $query): void
    {
        $query->where('is_sanctioned', true);
    }
}
