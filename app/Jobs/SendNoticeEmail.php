<?php

namespace App\Jobs;

use App\Models\Employee;
use App\Models\Notice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendNoticeEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $details;

    public $timeout = 7300; // 2 hours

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
        $roleIds = [];
        $id = $this->details['responseId'];
        $notice = Notice::where('id', $id)->first();
        if (isset($notice->role_id)) {
            $roleIds = explode(',', $notice->role_id);
        } else {
            $roleIds = null;
        }
        if (isset($notice->department_id)) {
            $departmentIds = explode(',', $notice->department_id);
        } else {
            $departmentIds = null;
        }
        if ($roleIds != null) {
            foreach ($roleIds as $key => $roleId) {
                if ($departmentIds != null) {
                    foreach ($departmentIds as $departmentId) {
                        $details = Employee::where('role_id', $roleId)->where('department_id', $departmentId)->where('status', '1')->get();
                        if (isset($details)) {
                            $this->sendMail($notice, $details);
                        }
                    }
                } else {
                    $employees = Employee::where('role_id', $roleId)->where('status', '1')->get();
                    $this->sendMail($notice, $employees);
                }
            }
        } elseif ($departmentIds != null) {
            foreach ($departmentIds as $departmentId) {
                $employees = Employee::where('department_id', $departmentId)->where('status', '1')->get();
            }
            $this->sendMail($notice, $employees);
        } else {
            $employees = Employee::where('status', '1')->get();
            $this->sendMail($notice, $employees);
        }
    }

    public function sendMail($notice, $employees)
    {
        $data = ['notice' => $notice];
        foreach ($employees as $employee) {
            Mail::send('backend.emails.notice', $data, function ($message) use ($notice, $employee) {
                $message->to($employee->email_address);
                $message->subject('#'.$notice->id.' New Notice Published ');
            });
        }
    }
}
