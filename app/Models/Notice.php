<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Notice extends Model
{
    use HasFactory;

    protected $table = 'notices';

    protected $fillable = [
        'title',
        'description',
        'attachment',
        'url',
        'status',
        'role_id',
        'department_id',
        'is_consent_required',
        'is_consent_skippable',
    ];

    protected $appends = ['is_consent_provided', 'is_consent_skipped', 'skipped_till', 'is_consent_overdue', 'is_eligible_for_consent_requirement'];

    protected function isConsentProvided(): Attribute
    {
        return Attribute::make(
            get: function () {
                return ! NoticeConsent::where([['user_id', Auth::user()->id], ['notice_id', $this->id], ['status', 1]])->whereNull('skip_date')->exists();
            },
        );
    }

    protected function isConsentSkipped(): Attribute
    {
        return Attribute::make(
            get: function () {
                return NoticeConsent::where([['user_id', Auth::user()->id], ['notice_id', $this->id], ['status', 1]])->whereNotNull('skip_date')->exists();
            },
        );
    }

    protected function noticeConsent(): Attribute
    {
        return Attribute::make(
            get: function () {
                $notice = NoticeConsent::where([['user_id', Auth::user()->id], ['notice_id', $this->id], ['status', 1]])->where(function ($q) {
                    $q->whereNull('skip_date')
                        ->orWhere('skip_date', '>', now());
                })->first();
                $createdDate = $notice ? Carbon::parse($notice->created_at)->format('d M Y | h:i A') : null;

                return $createdDate;
            },
        );
    }

    protected function skippedTill(): Attribute
    {
        return Attribute::make(
            get: function () {
                $consent = NoticeConsent::where([['user_id', Auth::user()->id], ['notice_id', $this->id], ['status', 1]])->whereNotNull('skip_date')->first();

                return $consent ? $consent->skip_date->format(' d M Y | H:i') : '-';
            },
        );
    }

    protected function isConsentOverdue(): Attribute
    {
        return Attribute::make(
            get: function () {
                $consent = NoticeConsent::where([['user_id', Auth::user()->id], ['notice_id', $this->id], ['status', 1]])->whereNotNull('skip_date')->first();

                return $consent ? $consent->skip_date->lessThan(now()) : false;
            },
        );
    }

    protected function isEligibleForConsentRequirement(): Attribute
    {
        return Attribute::make(
            get: function () {
                $employeeRoleId = (int) config('variable.employee_role_id');
                $roleIdsRaw = $this->role_id;

                if ($roleIdsRaw === null || $roleIdsRaw === '') {
                    return false;
                }
                $roleIds = array_map('intval', array_filter(explode(',', (string) $roleIdsRaw)));

                return in_array($employeeRoleId, $roleIds, true);
            },
        );
    }
}
