<?php

namespace App\Listeners;

use App\Events\DocumentReceivedPhysically;
use App\Events\DocumentRecordCreated;
use App\Events\DocumentReuploadMailSent;
use App\Events\DocumentUploaded;
use App\Events\DocumentVerificationStatusUpdated;
use App\Models\EmployeeDocument;
use App\Models\EmployeeDocumentRemark;
use Illuminate\Events\Dispatcher;

class EmployeeDocumentEventSubscriber
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the DocumentVerificationStatusUpdated event.
     */
    public function handleDocumentVerificationStatusUpdated(DocumentVerificationStatusUpdated $event): void
    {
        $this->createEmployeeDocumentRemark($event->employeeDocument, $event->remarks);
    }

    /**
     * Handle the DocumentUploaded event.
     */
    public function handleDocumentUploaded(DocumentUploaded $event): void
    {
        $defaultAdminRemarks = 'Document uploaded by admin team.';
        $remarks = $event->isAdminAction ? ($event->remarks ? $defaultAdminRemarks.' '.$event->remarks : $defaultAdminRemarks) : 'Document uploaded by hiree.';
        if (! $event->isAdminAction) {
            $event->employeeDocument->load('employee');
            $event->employeeDocument->employee->is_doc_link_expired = true;
            $event->employeeDocument->employee->save();
        }
        $this->createEmployeeDocumentRemark($event->employeeDocument, $remarks, false);
    }

    /**
     * Handle the DocumentRecordCreated event.
     */
    public function handleDocumentRecordCreated(DocumentRecordCreated $event): void
    {
        $this->createEmployeeDocumentRemark($event->employeeDocument, 'Document requested.', false);
    }

    /**
     * Handle the DocumentReceivedPhysically event.
     */
    public function handleDocumentReceivedPhysically(DocumentReceivedPhysically $event): void
    {
        $this->createEmployeeDocumentRemark($event->employeeDocument, 'Document was received physically.', false);
    }

    public function handleDocumentReuploadMailSent(DocumentReuploadMailSent $event): void
    {
        $this->createEmployeeDocumentRemark($event->employeeDocument, 'Document reupload mail sent.', false);
    }

    /**
     * Register the listeners for the subscriber.
     *
     * @return array<string, string>
     */
    public function subscribe(Dispatcher $events): array
    {

        return [
            DocumentVerificationStatusUpdated::class => 'handleDocumentVerificationStatusUpdated',
            DocumentUploaded::class => 'handleDocumentUploaded',
            DocumentRecordCreated::class => 'handleDocumentRecordCreated',
            DocumentReceivedPhysically::class => 'handleDocumentReceivedPhysically',
            DocumentReuploadMailSent::class => 'handleDocumentReuploadMailSent',
        ];
    }

    private function createEmployeeDocumentRemark(EmployeeDocument $employeeDocument, string $remarks = '', bool $isVisible = true)
    {
        EmployeeDocumentRemark::create([
            'employee_document_id' => $employeeDocument->id,
            'action_by' => auth()->user()?->id,
            'remarks' => $remarks,
            'changes' => json_encode($employeeDocument->getChanges()),
            'is_visible' => $isVisible,
        ]);
    }
}
