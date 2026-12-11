<?php

namespace Tests\Unit;

use App\Support\WorkDuration;
use PHPUnit\Framework\TestCase;

class WorkDurationTest extends TestCase
{
    public function test_work_duration_is_positive_and_excludes_open_clock_ins(): void
    {
        $this->assertSame(5400, WorkDuration::seconds('09:00:00', '10:30:00'));
        $this->assertNull(WorkDuration::seconds('09:00:00', null));
    }
}
