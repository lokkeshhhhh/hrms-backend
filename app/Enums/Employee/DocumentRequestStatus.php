<?php

namespace App\Enums\Employee;

use Illuminate\Support\Str;

enum DocumentRequestStatus: int
{
    case Rejected = 0;
    case Fulfilled = 1;
    case PendingVerification = 2;
    case PendingUpload = 3;
    case PendingPhysicalReceipt = 4;

    public function label(): string
    {
        return Str::headline($this->name);
    }

    public function legacyStatus(): int
    {
        return $this === self::PendingPhysicalReceipt ? self::Fulfilled->value : $this->value;
    }
}
