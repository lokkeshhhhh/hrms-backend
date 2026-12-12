<?php

namespace App\Enums\Employee;

enum EmployeeStatus: int
{
    case Inactive = 0;
    case Active = 1;
    case Onboarding = 2;
}
