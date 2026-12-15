<?php

namespace App\Enums\Leaves;

/** Status codes stored on leave applications and manager review records. */
enum LeaveStatus: int
{
    case Rejected = 0;

    case Approved = 1;

    case Pending = 2;

    case Cancelled = 3;

    public function label(): string
    {
        return $this->name;
    }

    /** Pending and approved applications reserve their date and any applicable quota. */
    public function reservesQuota(): bool
    {
        return $this === self::Pending || $this === self::Approved;
    }

    /** @return list<int> */
    public static function decisions(): array
    {
        return [self::Approved->value, self::Rejected->value];
    }
}
