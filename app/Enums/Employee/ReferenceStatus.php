<?php

namespace App\Enums\Employee;

enum ReferenceStatus: int
{
    case Failed = 0;
    case Verified = 1;
}
