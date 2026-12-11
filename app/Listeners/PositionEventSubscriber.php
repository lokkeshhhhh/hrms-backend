<?php

namespace App\Listeners;

use App\Enums\PositionLogStatus;
use App\Events\PositionApproved;
use App\Events\PositionCreated;
use App\Events\PositionUpdated;
use App\Models\Job;
use App\Models\JobApprovalLog;
use Illuminate\Events\Dispatcher;

class PositionEventSubscriber
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    private function deleteJobApprovalLogs(Job $job)
    {
        $job->jobApprovalLogs()->delete();
    }

    private function createJobApprovalLog(Job $job, int $logStatusValue)
    {
        JobApprovalLog::create([
            'job_id' => $job->id,
            'user_id' => auth()->user()->id,
            'activity' => PositionLogStatus::forLogComments()[$logStatusValue]['comment'],
        ]);
    }

    /**
     * Handle the CreditNoteCreated event.
     */
    public function handlePositionCreated(PositionCreated $event): void
    {
        $this->createJobApprovalLog($event->job, PositionLogStatus::CREATED->value);
    }

    /**
     * Handle the CreditNoteUpdated event.
     */
    public function handlePositionUpdated(PositionUpdated $event): void
    {
        $this->createJobApprovalLog($event->job, PositionLogStatus::UPDATED->value);
    }

    /**
     * Handle the CreditNoteDeleted event.
     */
    public function handlePositionApproved(PositionApproved $event): void
    {
        $this->deleteJobApprovalLogs($event->job);
        $this->createJobApprovalLog($event->job, PositionLogStatus::APPROVED->value);
    }

    /**
     * Register the listeners for the subscriber.
     *
     * @return array<string, string>
     */
    public function subscribe(Dispatcher $events): array
    {

        return [
            PositionCreated::class => 'handlePositionCreated',
            PositionUpdated::class => 'handlePositionUpdated',
            PositionApproved::class => 'handlePositionApproved',
        ];
    }
}
