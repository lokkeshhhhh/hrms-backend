<?php

namespace App\Jobs;

use App\Models\Flag;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendFlagEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $details;

    public $timeout = 7200; // 2 hours

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($details)
    {
        $this->details = $details;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $flagId = $this->details['id'];
        $flag = Flag::where('id', $flagId)->with('user')->first();
        $data = ['flag' => $flag];
        Mail::send('backend.emails.flagAssigned', $data, function ($message) use ($flag) {
            $message->to($flag->user->email);
            $message->subject('New Flag has been assigned');
        });
    }
}
