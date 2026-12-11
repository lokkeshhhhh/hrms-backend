<?php

namespace App\Console\Commands;

use App\Models\Employee;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

class ExpireDocumentLinks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'employee:expire-document-links';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sets the is_doc_link_expired to true for all employee records where doc_link_expiry_date is set to current date';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = date('Y-m-d');

        /** @var Collection $employees */
        $employees = Employee::where('is_doc_link_expired', '!=', null)
            ->where('is_doc_link_expired', false)
            ->where('doc_link_expiry_date', $today)
            ->get();

        $employees->each(function (Employee $employee) {
            $employee->is_doc_link_expired = true;
            $employee->save();
        });
    }
}
