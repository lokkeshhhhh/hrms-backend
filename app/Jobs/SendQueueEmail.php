<?php

namespace App\Jobs;

use App\Models\ScheduledInterview;
use App\Services\Recruitment\ScheduledInterviewService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendQueueEmail implements ShouldQueue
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
        $id = $this->details['interviewId'];
        $scheduledInterview = ScheduledInterview::where('id', $id)
            ->with([
                'response:id,name,designation_id,applied_for,job_vacancy_id,email' => [
                    'jobVacancy:id,job_id' => [
                        'Job:id,designation_id,title',
                    ],
                    'designation:id,name',
                ],
                'employee:id,fname,lname,email_address',
            ])
            ->first();

        if ($scheduledInterview->response->job_vacancy_id) {
            $title = $scheduledInterview->response->jobVacancy->Job->positionTitle;
        } elseif ($scheduledInterview->response->designation_id) {
            $title = $scheduledInterview->response->designation->name;
        } else {
            $title = $scheduledInterview->response->applied_for;
        }
        $interviewer = $scheduledInterview->employee;
        $data = ScheduledInterviewService::interviewEmailViewData($scheduledInterview, $title, forInterviewer: true);
        if ($scheduledInterview->status == 0) {
            Mail::send('backend.emails.interviewer', $data, function ($message) use ($interviewer, $title) {
                $message->to($interviewer['email_address']);
                $message->subject('Interview Cancelled | '.$title.' at Global Lancers');
            });
        } else {
            Mail::send('backend.emails.interviewer', $data, function ($message) use ($interviewer, $title) {
                $message->to($interviewer['email_address']);
                $message->subject('A interview has been scheduled for the '.$title.' positon');
            });
        }
    }
}
