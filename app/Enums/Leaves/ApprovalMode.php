<?php

namespace App\Enums\Leaves;

enum ApprovalMode: string
{
    case Automatic = 'automatic';
    case Manager = 'manager';
    case Hr = 'hr';
    case ManagerHr = 'manager_hr';
}
