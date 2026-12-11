<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendPOAReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $poaReport;

    public $timeout = 7200; // 2 hours

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($poaReport)
    {
        $this->poaReport = $poaReport;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $poaReport = $this->poaReport;
        $data = ['poaReport' => $poaReport];
        Mail::send('backend.emails.poaReport', $data, function ($message) use ($poaReport) {
            $message->to('abhivjvm@lancersglobal.com')->cc('arushijain@lancersglobal.com');
            if ($poaReport->week) {
                $message->subject('Weekly Plan Of Action Report');
            } else {
                $message->subject('Daily Plan Of Action Report');
            }
        });
    }
}
