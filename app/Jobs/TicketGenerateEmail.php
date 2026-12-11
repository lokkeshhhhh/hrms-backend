<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class TicketGenerateEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $ticket;

    protected $emails;

    public $timeout = 7200; // 2 hours

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($ticket, $emails)
    {
        $this->ticket = $ticket;
        $this->emails = $emails;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $emails = $this->emails;
        $ticket = $this->ticket;
        $data = ['ticket' => $ticket];
        foreach ($emails as $email) {
            Mail::send('backend.emails.ticket', $data, function ($message) use ($email) {
                $message->to($email);
                $message->subject('A new ticket has been generated.');
            });
        }
    }
}
