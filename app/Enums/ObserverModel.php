<?php

namespace App\Enums;

use App\Models\LeaveQuota;
use App\Models\Timelog;
use Illuminate\Database\Eloquent\Model;

enum ObserverModel: int
{
    case LEAVE_QUOTA = 1;
    case TIMELOG = 2;

    public function label(): string
    {
        return match ($this) {
            self::LEAVE_QUOTA => 'Leave Quota',
            self::TIMELOG => 'Time Log',
        };
    }

    public function model(): string
    {
        return match ($this) {
            self::LEAVE_QUOTA => LeaveQuota::class,
            self::TIMELOG => Timelog::class,
        };
    }

    public static function fromModel(Model $model): ?self
    {
        foreach (self::cases() as $case) {
            if ($model instanceof ($case->model())) {
                return $case;
            }
        }

        return null;
    }
}
