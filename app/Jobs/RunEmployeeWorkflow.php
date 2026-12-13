<?php

namespace App\Jobs;

use App\Services\Workflow\WorkflowExecution;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

final class RunEmployeeWorkflow implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public int $backoff = 30;

    public function __construct(public readonly int $instanceId)
    {
        $this->onQueue('employee-workflows');
    }

    public function middleware(): array
    {
        return [(new WithoutOverlapping('employee-workflow:'.$this->instanceId))->dontRelease()->expireAfter(180)];
    }

    public function handle(WorkflowExecution $execution): void
    {
        $execution->run($this->instanceId);
    }
}
