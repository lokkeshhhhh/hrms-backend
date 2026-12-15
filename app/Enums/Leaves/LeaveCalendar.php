<?php

namespace App\Enums\Leaves;

enum LeaveCalendar: string
{
    case Calendar = 'calendar';
    case Financial = 'financial';
    case Custom = 'custom';
}
