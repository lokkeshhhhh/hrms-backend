<?php

namespace App\Console\Commands;

use App\Models\Employee;
use Illuminate\Console\Command;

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
    protected $description = 'Sets the is_doc_link_expired to true for all employee records whose upload link expiry date has passed';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        Employee::where('document_details->is_doc_link_expired', false)
            ->where('document_details->doc_link_expiry_date', '<', today()->toDateString())
            ->update(['document_details->is_doc_link_expired' => true]);
    }
}
