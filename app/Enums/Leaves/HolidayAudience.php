<?php

namespace App\Enums\Leaves;

/** The calendar in which the holiday appears. A date can have one entry per audience. */
enum HolidayAudience: int
{
    case Employee = 1;

    case Client = 2;

    public function label(): string
    {
        return $this->name;
    }
}
