<?php

namespace App\Enums\Employee;

use Illuminate\Support\Str;

enum DocumentStatus: int
{
    case Rejected = 0;
    case Verified = 1;
    case PendingVerification = 2;

    public function label(): string
    {
        return Str::headline($this->name);
    }
}
