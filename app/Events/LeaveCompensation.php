<?php

namespace App\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final class LeaveCompensation implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly string $key,
        public readonly int $employeeId,
        public readonly string $kind,
        public readonly string $quantity,
        public readonly string $date,
    ) {}
}
