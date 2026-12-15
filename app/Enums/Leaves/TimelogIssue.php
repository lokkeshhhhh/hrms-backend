<?php

namespace App\Enums\Leaves;

/** Review warning codes returned by the approval checks and accepted by notifications. */
enum TimelogIssue: int
{
    case Missing = 1;

    case InsufficientApprovedTime = 2;

    public function description(): string
    {
        return match ($this) {
            self::Missing => 'Timelogs are not present for the day.',
            self::InsufficientApprovedTime => 'Approved timelogs total less than the required hours for the day.',
        };
    }
}
