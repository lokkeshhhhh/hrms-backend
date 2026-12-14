<?php

namespace App\Services\Recruitment;

use App\Enums\InterviewType;
use App\Http\Requests\ScheduledInterviewRequest;
use App\Jobs\SendQueueEmail;
use App\Jobs\SendQueueEmailToApplicant;
use App\Models\Designation;
use App\Models\Dropdown;
use App\Models\Employee;
use App\Models\HrResponse;
use App\Models\InterpersonalSkill;
use App\Models\Responses;
use App\Models\ScheduledInterview;
use App\Models\Skill;
use App\Models\SkillResponse;
use App\Models\User;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpKernel\Exception\HttpException;

// use Illuminate\Support\Facades\DB;
class ScheduledInterviewService
{
    /**
     * Prepares skill, assessment, and scheduling options for interview screens.
     */
    private function getInterviewViewData(?int $employeeId = null)
    {
        $allSkills = Skill::where('status', 1)->select('id', 'name', 'type')->toBase()->get();
        $todayDate = Carbon::now()->format('Y-m-d');
        $data = [];
        $data['must_have_skills'] = $allSkills->filter(fn ($skill) => $skill->type === 1)->values();
        $data['good_to_have_skills'] = $allSkills->filter(fn ($skill) => $skill->type === 2)->values();
        $data['reasons'] = Dropdown::where('key', 'reason_for_rejection')->where('status', 1)->pluck('value', 'id');
        $data['designations'] = Designation::where('status', 1)->oldest('name')->pluck('name', 'id');
        $data['interpersonal_skills'] = InterpersonalSkill::where('status', 1)->pluck('name', 'id');
        $data['skill_levels'] = SkillResponse::$skillLevels;
        $data['interview_types'] = interviewTypes();
        if (is_null($employeeId)) {
            $data['employees'] = Employee::working()->where(function ($query) {
                $query->whereNull('resignation_date')->whereNull('last_working_date');
            })->oldest('fname')->select('id', 'fname', 'mname', 'lname')->get();
            $allInterviews = ScheduledInterview::with(['employee:id,fname,mname,lname', 'response:id,name,phone,applied_for,linked_in_url,resume,portfolio,job_vacancy_id,designation_id' => ['designation:id,name', 'jobVacancy:id,job_id' => ['Job:id,title,designation_id']]])->withExists('interviewResponse')->get();
            $data['allInterviews'] = $allInterviews;
            $todayInterview = $allInterviews->where('date', '=', $todayDate)->where('interview_response_exists', false)->whereNotIn('status', [0])->values();
            $upcomingInterview = $allInterviews->where('date', '>', $todayDate)->sortBy('date')->values();
            $incompleteInterview = $allInterviews->filter(function ($item) use ($todayDate) {
                return $item->date < $todayDate && ($item->skill_interviews_status === null && $item->interview_response_exists === false) && $item->status != 0;
            })->sortByDesc('date')->values();
            $pastInterview = $allInterviews->filter(function ($item) use ($todayDate) {
                return $item->date >= now()->subDays(90)->format('Y-m-d') && $item->date <= $todayDate && ($item->interview_response_exists === true || $item->skill_interviews_status !== null || $item->status == 0);
            })->sortByDesc('date')->values();
            $data['todayInterview'] = $todayInterview;
            $data['upcomingInterview'] = $upcomingInterview;
            $data['incompleteInterview'] = $incompleteInterview;
            $data['pastInterview'] = $pastInterview;
        } else {
            $data['interviews'] = ScheduledInterview::where('employee_id', $employeeId)->whereDate('date', '>', Carbon::now()->subDays(7))->with(['response:id,name,phone,applied_for,linked_in_url,resume,portfolio,job_vacancy_id,designation_id' => ['designation:id,name', 'jobVacancy:id,job_id' => ['Job:id,title,designation_id']]])->latest('date')->get();
        }

        return $data;
    }

    /**
     * Groups today's, upcoming, past, and incomplete interviews for the scheduling page.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('interview_read_all')) {
            $data = $this->getInterviewViewData();
            $interviewTypes = $data['interview_types'];
            $skillLevels = $data['skill_levels'];
            $employees = $data['employees'];
            $reasons = $data['reasons'];
            $designations = $data['designations'];
            $interpersonalSkills = $data['interpersonal_skills'];
            $mustHaveSkills = $data['must_have_skills'];
            $goodToHaveSkills = $data['good_to_have_skills'];
            $todayInterview = $data['todayInterview'];
            $upcomingInterview = $data['upcomingInterview'];
            $incompleteInterview = $data['incompleteInterview'];
            $pastInterview = $data['pastInterview'];

            return compact('todayInterview', 'upcomingInterview', 'pastInterview', 'incompleteInterview', 'employees', 'designations', 'reasons', 'interviewTypes', 'skillLevels', 'interpersonalSkills', 'mustHaveSkills', 'goodToHaveSkills');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Returns the interviews available to the signed-in interviewer.
     */
    public function interviews()
    {
        try {
            /** @var User $authUser */
            $authUser = auth()->user();
            abort_if($authUser->cannot('interview_read'), 403, 'Unauthorized access.');
            /** @var ?int $employeeId */
            $employeeId = Employee::where('user_id', $authUser->id)->value('id');
            abort_if(is_null($employeeId), 400, 'An error occurred, please retry.');
            $data = $this->getInterviewViewData($employeeId);
            $interviewTypes = $data['interview_types'];
            $skillLevels = $data['skill_levels'];
            $interviews = $data['interviews'];
            $reasons = $data['reasons'];
            $designations = $data['designations'];
            $interpersonalSkills = $data['interpersonal_skills'];
            $mustHaveSkills = $data['must_have_skills'];
            $goodToHaveSkills = $data['good_to_have_skills'];

            return compact('interviews', 'designations', 'reasons', 'interviewTypes', 'interpersonalSkills', 'mustHaveSkills', 'goodToHaveSkills', 'skillLevels');
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    /**
     * Schedules an interview and updates the applicant's recruitment record.
     */
    public function store(ScheduledInterviewRequest $request)
    {
        try {
            abort_if(auth()->user()->cannot('interview_create'), 403, 'Unauthorized action.');
            // TODO: Take confirmation to remove below check.
            /** @var ?ScheduledInterview */
            $existingScheduledInterview = ScheduledInterview::where('job_response_id', $request->id)->latest()->select('id', 'status')->first();
            abort_if($existingScheduledInterview && $existingScheduledInterview->status == 1, 400, 'An interview has already been scheduled, please check.');
            /** @var int $interviewerUserId */
            $interviewerUserId = Employee::where('id', $request->employee_id)->value('user_id');
            /** @var ?HrResponse */
            $hrResponse = HrResponse::where('job_response_id', $request->id)->select('id', 'refer_by')->first();
            abort_if($hrResponse && $hrResponse->refer_by == $interviewerUserId, 400, 'Interviewer and referer cannot be the same person.');
            $scheduledInterview = $this->createOrUpdateScheduledInterview($request, 'create');
            $scheduledInterview->save();
            $this->sendMail($scheduledInterview->id);

            return response()->json(['message' => 'Interview scheduled successfully.']);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage()], $th instanceof HttpException ? $th->getStatusCode() : 500);
        }
    }

    /**
     * Updates the interview status and the applicant's HR response when applicable.
     */
    public function toggleStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('interview_update')) {
            $scheduledInterview = ScheduledInterview::where('id', $request->id)->latest()->first();
            // $hrResponse = HrResponse::where('job_response_id', $scheduledInterview->job_response_id)->first();
            $scheduledInterview->status = $request->status;
            $scheduledInterview->remarks = $request->remarks;
            $scheduledInterview->count = $scheduledInterview->count + 1;
            if ($scheduledInterview->save()) {
                $this->sendMail($scheduledInterview->id);

                // $hrResponse->lead_status = "Interested";
                // $hrResponse->update();
                return response()->json(['success' => 'Interview cancelled successfully.']);
            } else {
                return response()->json(['error' => 'An error occurred.']);
            }
        } else {
            return response()->json(['error' => 'Unauthorized Access']);
        }
    }

    /**
     * Loads the scheduled interview for editing.
     */
    public function edit(Request $request)
    {
        if (auth()->user()->hasPermissionTo('interview_update')) {
            $scheduled = ScheduledInterview::where('id', $request->id)->first();

            return response()->json(['data' => $scheduled]);
        } else {
            return response()->json(['error', 'Unauthorized Access']);
        }
    }

    /**
     * Updates the interview schedule and related applicant records.
     */
    public function update(ScheduledInterviewRequest $request)
    {
        try {
            abort_if(auth()->user()->cannot('interview_update'), 403, 'Unauthorized action');
            /** @var int $interviewerUserId */
            $interviewerUserId = Employee::where('id', $request->employee_id)->value('user_id');
            /** @var ScheduledInterview */
            $scheduledInterview = ScheduledInterview::where('id', $request->id)->first();
            /** @var ?HrResponse */
            $hrResponse = HrResponse::where('job_response_id', $scheduledInterview->job_response_id)->select('id', 'refer_by')->first();
            abort_if($hrResponse && $hrResponse->refer_by == $interviewerUserId, 400, 'Referrer and Interviewer cannot be the same.');
            $scheduledInterview = $this->createOrUpdateScheduledInterview($request, 'update', $scheduledInterview);
            $scheduledInterview->save();
            $this->sendMail($scheduledInterview->id);

            return ApiPayload::result('message', 'Interview rescheduled successfully.');
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    /**
     * Loads the applicant, posting, and assessment details for an interview.
     */
    public function viewDetails($id)
    {
        if (auth()->user()->hasPermissionTo('interview_read')) {
            // TODO: Move to action
            /** @var ?Responses $response */
            $response = Responses::where('id', $id)->with(['status:id,value', 'source:id,value', 'jobVacancy:id,job_id' => ['Job:id,title,designation_id'], 'remarks:id,value', 'portalName:id,value', 'hrResponse:id,job_response_id,total_experience,experience,experience_remarks,remarks,refer_by,lead_status_id,lead_status,current_location,home_location,job_change_reason_id,reason,availability,current_ctc,current_in_hand,expected_min_in_hand,expected_max_in_hand' => ['user:id,name', 'leadStatus:id,value', 'jobChangeReason:id,value']])->select(['id', 'name', 'email', 'phone', 'linked_in_url', 'skills', 'status_id', 'source_id', 'resume', 'portfolio', 'department_id', 'sub_department_id', 'designation_id', 'job_vacancy_id', 'employment_type', 'special_remarks_id', 'other_remarks', 'portal_name_id', 'jd_match', 'applied_for', 'type', 'current_in_hand', 'expected_in_hand', 'max_expected_in_hand'])->first();
            if (is_null($response)) {
                return ApiPayload::result('error', 'Response not found, please check & retry.');
            }
            if (auth()->user()->canAny(['response.view_interview_history', 'response.view_all_details'])) {
                $response->load(['skillResponses' => function ($query) {
                    $query->whereNull('scheduled_interview_id')->with('designation:id,name')->select(['id', 'job_response_id', 'scheduled_interview_id', 'status', 'eligible_designation', 'old_skill_level', 'attitude', 'experience', 'remarks', 'salary_justification', 'demanded_salary', 'justified_salary']);
                }, 'interviews:id,job_response_id,round,skill_interviews_status,employee_id,date,time,reason_id,remarks' => ['RejectionReason:id,value', 'employee:id,user_id,fname,mname,lname', 'interviewResponse:id,job_response_id,scheduled_interview_id,status,eligible_designation,salary_justification,demanded_salary,justified_salary,skill_level,attitude,communication_level,must_have_skills,good_to_have_skills,interpersonal_skills,experience,remarks,projects' => ['designation:id,name']]]);
            }
            $skillLevels = SkillResponse::$skillLevels;
            $employmentTypes = Responses::$employmentTypes;
            $allSkills = Skill::pluck('name', 'id');
            $allInterpersonalSkills = InterpersonalSkill::pluck('name', 'id');

            return compact('response', 'allSkills', 'allInterpersonalSkills', 'employmentTypes', 'skillLevels');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Queues a scheduling notification for the interview recipient.
     */
    public function sendMail($id)
    {
        $interviewId = $id;
        $details = ['interviewId' => $interviewId];
        // send all mail in the queue.
        $job = (new SendQueueEmail($details))->delay(now()->addSeconds(2));
        dispatch($job);
    }

    /**
     * Queues an interview email for the selected applicant.
     */
    public function sendMailToApplicant(Request $request)
    {
        $responseId = $request->id;
        $flag = $request->flag;
        $details = ['responseId' => $responseId, 'flag' => $flag, 'location' => config('custom.locationLink')];
        // send all mail in the queue.
        $job = (new SendQueueEmailToApplicant($details))->delay(now()->addSeconds(4));
        dispatch($job);
        if ($job) {
            return response()->json(['success' => 'Email Sent Successfully']);
        } else {
            return response()->json(['error' => 'An error occurred.']);
        }
    }

    /**
     * Builds the view data shared by the interview emails.
     */
    public static function interviewEmailViewData(ScheduledInterview $scheduledInterview, ?string $title, bool $forInterviewer = false): array
    {
        $status = match (true) {
            $scheduledInterview->status == 0 => 'cancelled',
            $scheduledInterview->count > 1 => 'rescheduled',
            default => 'scheduled',
        };
        $applicantName = $scheduledInterview->response->name;
        $recipientName = $forInterviewer ? $scheduledInterview->employee->fullName : $applicantName;
        $link = trim((string) $scheduledInterview->link);
        $hasMeetingLink = filter_var($link, FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($link, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true);
        $isOnline = $scheduledInterview->type === 'online' || $scheduledInterview->type !== 'offline' && $hasMeetingLink;
        $meetingLink = $isOnline && $hasMeetingLink ? $link : null;
        $date = $scheduledInterview->date;
        $time = $scheduledInterview->time;
        $startsAt = $time ? Carbon::parse(trim($date.' '.$time), config('app.timezone')) : null;
        $interviewDetails = ['Role' => $title, 'Round' => $scheduledInterview->round ?: null, 'Date' => $date ? Carbon::parse($date)->format('l, j F Y') : 'To be confirmed', 'Time' => $startsAt ? $startsAt->format('g:i A T (\U\T\CP)') : 'To be confirmed', 'Format' => $isOnline ? 'Online' : 'In person at the Global Lancers office'];
        if ($forInterviewer) {
            $interviewDetails = ['Applicant' => $applicantName ?: 'Unavailable', 'Type' => InterviewType::tryFrom((int) $scheduledInterview->interview_type)?->displayText()] + $interviewDetails;
        }

        return ['title' => $title, 'status' => $status, 'applicantName' => $applicantName, 'greeting' => filled($recipientName) ? 'Hi '.$recipientName.',' : ($forInterviewer ? 'Hi,' : 'Hello,'), 'interviewDetails' => array_filter($interviewDetails, fn ($value) => filled($value)), 'cancellationReason' => $scheduledInterview->remarks, 'isOnline' => $isOnline, 'meetingLink' => $meetingLink, 'actionUrl' => $isOnline ? $meetingLink : 'https://maps.app.goo.gl/DSJeAYrKu1HXnXJq7', 'actionLabel' => $isOnline ? 'Join interview' : 'Get directions', 'careersEmail' => config('variable.careers_email_id')];
    }

    /**
     * Filters interviews by date and assessment completion.
     */
    public function filter(Request $request)
    {
        if (auth()->user()->hasPermissionTo('interview_read_all')) {
            if (! ($request->start_date && $request->end_date)) {
                return $this->index();
            }
            $todayDate = now()->format('Y-m-d');
            $startDate = $request->start_date;
            $endDate = $request->end_date;
            $incompleteEndDate = $endDate >= $todayDate ? now()->subDay()->format('Y-m-d') : $endDate;
            $pastEndDate = $endDate >= $todayDate ? $todayDate : $endDate;
            $data = $this->getInterviewViewData();
            $interviewTypes = $data['interview_types'];
            $skillLevels = $data['skill_levels'];
            $employees = $data['employees'];
            $reasons = $data['reasons'];
            $designations = $data['designations'];
            $interpersonalSkills = $data['interpersonal_skills'];
            $mustHaveSkills = $data['must_have_skills'];
            $goodToHaveSkills = $data['good_to_have_skills'];
            $allInterviews = $data['allInterviews'];
            $todayInterview = $data['todayInterview'];
            $upcomingInterview = $data['upcomingInterview'];
            $incompleteInterview = $allInterviews->filter(function ($item) use ($startDate, $incompleteEndDate) {
                return $item->date >= $startDate && $item->date <= $incompleteEndDate && ($item->interview_response_exists === false && $item->skill_interviews_status === null) && $item->status != 0;
            })->sortByDesc('date')->values();
            $pastInterview = $allInterviews->filter(function ($item) use ($startDate, $pastEndDate) {
                return $item->date >= $startDate && $item->date <= $pastEndDate && ($item->interview_response_exists == true || $item->skill_interviews_status != null || $item->status == 0);
            })->sortByDesc('date')->values();

            return compact('todayInterview', 'upcomingInterview', 'pastInterview', 'incompleteInterview', 'employees', 'designations', 'reasons', 'interviewTypes', 'skillLevels', 'interpersonalSkills', 'mustHaveSkills', 'goodToHaveSkills', 'startDate', 'endDate');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Persists a new interview or applies scheduling changes to an existing one.
     */
    private function createOrUpdateScheduledInterview($request, $type = 'create', ?ScheduledInterview $existingScheduledInterview = null)
    {
        $scheduledInterview = isset($existingScheduledInterview) ? $existingScheduledInterview : new ScheduledInterview;
        $scheduledInterview->employee_id = $request->employee_id;
        $scheduledInterview->type = $request->type;
        $scheduledInterview->date = $request->date;
        $scheduledInterview->time = $request->time;
        $scheduledInterview->link = $request->link;
        $scheduledInterview->round = $request->round;
        $scheduledInterview->interview_type = $request->interview_type;
        $scheduledInterview->can_fill_additional_input = $request->can_fill_additional_input;
        if ($type === 'update') {
            // $scheduledInterview->job_response_id = $request->job_response_id; //! Job response should not be updated as per request, if it's not a direct input field
            $scheduledInterview->count = $scheduledInterview->count + 1;
            $scheduledInterview->status = 1;
            $scheduledInterview->remarks = null;
        } elseif ($type === 'create') {
            $scheduledInterview->job_response_id = $request->id;
            $scheduledInterview->count = 1;
        }
        $scheduledInterview->save();

        return $scheduledInterview;
    }
}
