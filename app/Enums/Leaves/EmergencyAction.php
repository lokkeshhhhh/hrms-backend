<?php

namespace App\Enums\Leaves;

enum EmergencyAction: string
{
    case Reject = 'reject';
    case Override = 'override';
    case ConvertToLwp = 'convert_to_lwp';
}
