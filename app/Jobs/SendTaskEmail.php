<?php

namespace App\Jobs;

use App\Models\Task;
use App\Models\TaskEmployee;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendTaskEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $details;

    protected $status;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($details, $status)
    {
        $this->details = $details;
        $this->status = $status;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $id = $this->details['id'];
        $task = Task::where('id', $id)->first();
        $taskEmployees = TaskEmployee::where('task_id', $id)->get();

        foreach ($taskEmployees as $item) {
            $data = ['task' => $task, 'status' => $this->status, 'item' => $item];
            if ($this->status == 'new') {
                Mail::send('backend.emails.task', $data, function ($message) use ($task, $item) {
                    $message->to($item->user->email);
                    $message->subject('#'.$task->id.': '.$task->name.' | For project : '.$task->project->name.' is assigned to you.');
                });
            } elseif ($this->status == 'updated') {
                Mail::send('backend.emails.task', $data, function ($message) use ($task, $item) {
                    $message->to($item->user->email);
                    $message->subject('#'.$task->id.': '.$task->name.'| For project : '.$task->project->name.' is updated');
                });
            } else {
                Mail::send('backend.emails.task', $data, function ($message) use ($task, $item) {
                    $message->to($item->user->email);
                    $message->subject('#'.$task->id.': '.$task->name.'| For project : '.$task->project->name.' status is updated.');
                });
            }
        }
    }
}
