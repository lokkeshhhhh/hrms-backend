<?php

namespace App\Jobs;

use App\Services\Storage\StorageMigrationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

final class ProcessStorageMigration implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 600;

    public array $backoff = [15, 30, 90];

    public function __construct(public readonly int $migrationId)
    {
        $this->onQueue('storage-migrations');
    }

    public function middleware(): array
    {
        return [(new WithoutOverlapping('storage-migration:'.$this->migrationId))->releaseAfter(30)->expireAfter($this->timeout + 30)];
    }

    public function handle(StorageMigrationService $migration): void
    {
        $migration->run($this->migrationId);
    }
}
