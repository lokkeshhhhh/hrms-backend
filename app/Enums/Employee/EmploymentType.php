<?php

namespace App\Enums\Employee;

enum EmploymentType: int
{
    case FTE = 1;
    case CONTRACT_EMPLOYEE = 2;
    case PROFESSIONAL = 3;
    case STIPEND = 4;

    public function label(): string
    {
        return match ($this) {
            self::FTE => 'FTE',
            self::CONTRACT_EMPLOYEE => 'Contract Employee',
            self::PROFESSIONAL => 'Professional',
            self::STIPEND => 'Stipend',
        };
    }
}
