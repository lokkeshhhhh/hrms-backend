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

class SendQueueEmailToApplicant implements ShouldQueue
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
        $responseId = $this->details['responseId'];
        $flag = $this->details['flag'];
        $scheduledInterview = ScheduledInterview::where('id', $responseId)
            ->with([
                'response:id,designation_id,applied_for,job_vacancy_id,email' => [
                    'jobVacancy:id,job_id' => [
                        'Job:id,designation_id,title',
                    ],
                    'designation:id,name',
                ],
            ])
            ->first();

        if ($scheduledInterview->response->job_vacancy_id) {
            $title = $scheduledInterview->response->jobVacancy->Job->positionTitle;
        } elseif ($scheduledInterview->response->designation_id) {
            $title = $scheduledInterview->response->designation->name;
        } else {
            $title = $scheduledInterview->response->applied_for;
        }
        $applicantResponse = $scheduledInterview->response;
        $data = ScheduledInterviewService::interviewEmailViewData($scheduledInterview, $title);
        if ($flag == 0) {
            Mail::send('backend.emails.applicant', $data, function ($message) use ($applicantResponse, $title) {
                $message->to($applicantResponse['email']);
                $message->subject('Interview Cancelled | '.$title.' at Global Lancers');
            });
        } else {
            Mail::send('backend.emails.applicant', $data, function ($message) use ($applicantResponse, $title) {
                $message->to($applicantResponse['email']);
                $message->subject('Interview at Global Lancers for the '.$title.' position');
            });
        }
    }
}
