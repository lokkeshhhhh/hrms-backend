<?php

namespace App\Enums\Leaves;

enum ExtraWorkingCompensation: string
{
    case Monetary = 'monetary';
    case CompensatoryOff = 'compensatory_off';
    case PaidLeaveCredit = 'paid_leave_credit';
}
