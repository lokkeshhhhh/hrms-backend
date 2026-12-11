<?php

namespace App\Listeners;

use App\Events\EmployeeDocumentAccessed;

class LogDocumentAccessActivity
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(EmployeeDocumentAccessed $event): void
    {
        activity('employee_document_access')
            ->performedOn($event->employee)
            ->event('document_accessed')
            ->log($event->message);
    }
}
