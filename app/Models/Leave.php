<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Leave extends Model
{
    use HasFactory;

    protected $table = 'leaves';

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'is_sanctioned',
        'duration',
        'date',
        'memo',
        'remarks',
        'status',
        'assigned_to',
        'is_info_requested',
        'attachment',
        'is_emergency',
    ];

    // Leave Status
    // Pending - 2
    // Approved - 1
    // Rejected - 0
    // Cancelled/Revoked - 3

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
        return $this->hasOne(LeaveApproval::class, 'leave_id', 'id');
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
        $query->where('status', 0);
    }

    /**
     * Scope a query to only include approved leaves.
     */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', 1);
    }

    /**
     * Scope a query to only include pending leaves.
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', 2);
    }

    /**
     * Scope a query to only include cancelled leaves.
     */
    public function scopeCancelled(Builder $query): void
    {
        $query->where('status', 3);
    }

    /**
     * Scope a query to only include half day leaves.
     */
    public function scopeHalfDay(Builder $query): void
    {
        $query->where('duration', 'half');
    }

    /**
     * Scope a query to only include leaves of given type.
     */
    public function scopeOfType(Builder $query, int|array $leaveTypeId): void
    {
        if (is_array($leaveTypeId)) {
            $query->whereIn('leave_type_id', [$leaveTypeId]);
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
