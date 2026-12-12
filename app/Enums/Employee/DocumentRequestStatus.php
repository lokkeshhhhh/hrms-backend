<?php

namespace App\Enums\Employee;

enum DocumentRequestStatus: int
{
    case Rejected = 0;
    case Fulfilled = 1;
    case PendingVerification = 2;
    case PendingUpload = 3;
    case PendingPhysicalReceipt = 4;

    public function legacyStatus(): int
    {
        return $this === self::PendingPhysicalReceipt ? self::Fulfilled->value : $this->value;
    }
}
