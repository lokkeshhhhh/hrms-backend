<?php

namespace App\Enums\Employee;

enum ExitStatus: int
{
    case Pending = 0;
    case Deboarded = 1;
    case Settled = 2;
}
