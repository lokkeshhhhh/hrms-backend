<?php

namespace App\Enums\Leaves;

enum WorkingDayRestriction: string
{
    case WorkingDays = 'working_days';
    case NonWorkingDays = 'non_working_days';
    case AnyDay = 'any_day';
}
