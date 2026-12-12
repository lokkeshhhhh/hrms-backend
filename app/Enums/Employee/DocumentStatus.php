<?php

namespace App\Enums\Employee;

enum DocumentStatus: int
{
    case Rejected = 0;
    case Verified = 1;
    case PendingVerification = 2;
    case PendingUpload = 3;
}
