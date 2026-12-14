<?php

namespace App\Services\Recruitment;

use App\Http\Requests\ResponseRequest;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Dropdown;
use App\Models\Employee;
use App\Models\InterpersonalSkill;
use App\Models\Job;
use App\Models\JobVacancy;
use App\Models\Responses;
use App\Models\Skill;
use App\Models\SkillResponse;
use App\Services\ResponseDatatableService;
use App\Support\ApiPayload;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ResponsesService
{
    // Job response from backend
    /**
     * Prepares employee, skill, source, status, and interview filters for the applicant list.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('response_read')) {
            $dropdowns = Dropdown::where('status', 1)->whereIn('key', ['reason_for_rejection', 'response_source', 'response_status', 'lead_status'])->select(['id', 'key', 'value'])->toBase()->get();
            $reasons = $dropdowns->where('key', 'reason_for_rejection')->all();
            $statuses = $dropdowns->where('key', 'response_status')->values()->all();
            $sources = $dropdowns->where('key', 'response_source')->values()->all();
            $leadStatuses = $dropdowns->where('key', 'lead_status')->values()->all();
            $employees = Employee::working()->where(function ($query) {
                $query->whereNull('resignation_date')->whereNull('last_working_date');
            })->oldest('fname')->select('id', 'fname', 'mname', 'lname')->get();
            $designations = Designation::orderBy('name', 'asc')->select(['id', 'name'])->get();
            $skills = Skill::where('status', '1')->select(['id', 'name'])->get();
            $interviewTypes = interviewTypes();
            $noticePeriodOptions = [0 => 'Immediate', 7 => '7 Days', 15 => '15 Days', 30 => '30 Days', 45 => '45 Days', 60 => '60 Days', 90 => '90 Days', 91 => 'More than 90 Days'];
            $experienceOptions = ['0-1' => '0 to 1 Year', '1-3' => '1 to 3 Years', '3-5' => '3 to 5 Years', '5-10' => '5 to 10 Years', '10+' => 'More than 10 Years'];
            $referUsers = Responses::whereHas('user', function ($q) {
                $q->where('name', '!=', 'developer');
            })->with(['user' => function ($q) {
                $q->select('users.id', 'users.name');
            }])->get()->pluck('user')->unique('id')->filter()->sortBy('name')->values();

            return compact('employees', 'designations', 'skills', 'reasons', 'statuses', 'sources', 'leadStatuses', 'interviewTypes', 'noticePeriodOptions', 'experienceOptions', 'referUsers');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Returns the filtered applicant rows used by the recruitment table.
     */
    public function getResponses(Request $request)
    {
        return (new ResponseDatatableService)->getResponses($request);
    }

    /**
     * Loads departments, application sources, response statuses, and employment types for a new applicant response.
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('response_create')) {
            $departments = Department::where('status', 1)->select('id', 'name')->get();
            $dropdowns = Dropdown::whereIn('key', ['response_status', 'portal_name', 'special_remarks', 'response_source'])->where('status', 1)->select('id', 'key', 'value')->toBase()->get();
            $portalNames = $dropdowns->where('key', 'portal_name')->pluck('value', 'id')->all();
            $specialRemarks = $dropdowns->where('key', 'special_remarks')->pluck('value', 'id')->all();
            $responseStatus = $dropdowns->where('key', 'response_status')->pluck('value', 'id')->all();
            $responseSource = $dropdowns->where('key', 'response_source')->pluck('value', 'id')->all();
            $employmentTypes = Responses::$employmentTypes;

            return compact('portalNames', 'specialRemarks', 'departments', 'responseStatus', 'responseSource', 'employmentTypes');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Creates an applicant record using the submitted response details.
     */
    public function store(ResponseRequest $request)
    {
        $request->validate(['resume' => 'required|file|mimes:pdf,jpeg,png|max:5120', 'portfolio' => 'nullable|file|mimes:pdf,jpeg,png|max:20480']);
        try {
            abort_if(auth()->user()->cannot('response_create'), 403, 'Unauthorized action.');
            $nameSlug = Str::slug($request->name);
            $portfolio = null;
            $resume = null;
            if ($request->hasFile('resume')) {
                $resumeFile = $request->file('resume');
                $resumeFilename = $nameSlug.time();
                $resume = storeMedia($resumeFile, $resumeFilename, 'storage/files/resumes/');
            }
            if ($request->hasFile('portfolio')) {
                $portfolioFile = $request->file('portfolio');
                $portfolioFilename = $nameSlug.time();
                $portfolio = storeMedia($portfolioFile, $portfolioFilename, 'storage/files/portfolio/');
            }
            Responses::create(['name' => $request->name, 'email' => $request->email, 'phone' => $request->phone, 'linked_in_url' => $request->linked_in_url, 'resume' => $resume, 'portfolio' => $portfolio, 'department_id' => $request->department_id, 'sub_department_id' => $request->sub_department_id, 'designation_id' => $request->designation_id, 'job_vacancy_id' => $request->job_vacancy_id, 'employment_type' => $request->employment_type, 'skills' => implode(',', $request->skills), 'jd_match' => $request->jd_match, 'status_id' => $request->status_id, 'source_id' => $request->source_id, 'portal_name_id' => $request->source_id == config('variable.job_portal_response_source_id') ? $request->portal_name_id : null, 'special_remarks_id' => $request->special_remarks_id, 'other_remarks' => $request->other_remarks, 'additional_comment' => $request->additional_comment, 'highest_qualification' => $request->highest_qualification, 'graduation_year' => $request->graduation_year, 'portfolio_links' => $request->portfolio_links ? implode(',', $request->portfolio_links) : null]);

            return ApiPayload::result('message', 'Response stored successfully.');
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    /**
     * Loads the applicant response and the recruitment field options used to update it.
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('response_update')) {
            $response = Responses::where('id', $id)->first();
            $departments = Department::where('status', 1)->select('id', 'name')->get();
            $dropdowns = Dropdown::whereIn('key', ['response_status', 'portal_name', 'special_remarks', 'response_source'])->where('status', 1)->select('id', 'key', 'value')->toBase()->get();
            $portalNames = $dropdowns->where('key', 'portal_name')->pluck('value', 'id')->all();
            $specialRemarks = $dropdowns->where('key', 'special_remarks')->pluck('value', 'id')->all();
            $responseStatus = $dropdowns->where('key', 'response_status')->pluck('value', 'id')->all();
            $responseSource = $dropdowns->where('key', 'response_source')->pluck('value', 'id')->all();
            $employmentTypes = Responses::$employmentTypes;

            return compact('response', 'departments', 'portalNames', 'specialRemarks', 'responseStatus', 'responseSource', 'employmentTypes');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Updates the applicant's response and recruitment details.
     */
    public function update(ResponseRequest $request, $id)
    {
        try {
            abort_if(auth()->user()->cannot('response_update'), 403, 'Unauthorized action.');
            /** @var ?Responses $response */
            $response = Responses::where('id', $id)->first();
            abort_if(is_null($response), 404, 'Record not found.');
            $fileValidations = ['resume' => 'nullable|file|mimes:pdf,jpeg,png|max:5120', 'portfolio' => 'nullable|file|mimes:pdf,jpeg,png|max:20480'];
            if (is_null($response->resume)) {
                $fileValidations['resume'] = 'nullable|file|mimes:pdf,jpeg,png|max:5120';
            }
            $validator = Validator::make($request->only(['resume', 'portfolio']), $fileValidations);
            if ($validator->fails()) {
                return ApiPayload::invalid($validator);
            }
            $nameSlug = Str::slug($request->name);
            $portfolio = $response->portfolio;
            $resume = $response->resume;
            if ($request->hasFile('resume')) {
                $resumeFile = $request->file('resume');
                $resumeFilename = $nameSlug.time();
                $resume = storeMedia($resumeFile, $resumeFilename, 'storage/files/resumes/');
            }
            if ($request->hasFile('portfolio')) {
                $portfolioFile = $request->file('portfolio');
                $portfolioFilename = $nameSlug.time();
                $portfolio = storeMedia($portfolioFile, $portfolioFilename, 'storage/files/portfolio/');
            }
            $response->update(['name' => $request->name, 'email' => $request->email, 'phone' => $request->phone, 'linked_in_url' => $request->linked_in_url, 'resume' => $resume, 'portfolio' => $portfolio, 'department_id' => $request->department_id, 'sub_department_id' => $request->sub_department_id, 'designation_id' => $request->designation_id, 'job_vacancy_id' => $request->job_vacancy_id, 'employment_type' => $request->employment_type, 'skills' => implode(',', $request->skills), 'jd_match' => $request->jd_match, 'status_id' => $request->status_id, 'source_id' => $request->source_id, 'portal_name_id' => $request->source_id == config('variable.job_portal_response_source_id') ? $request->portal_name_id : null, 'special_remarks_id' => $request->special_remarks_id, 'other_remarks' => $request->other_remarks, 'additional_comment' => $request->additional_comment, 'highest_qualification' => $request->highest_qualification, 'graduation_year' => $request->graduation_year, 'portfolio_links' => $request->portfolio_links ? implode(',', $request->portfolio_links) : null]);

            return ApiPayload::result('message', 'Response updated successfully.');
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    /**
     * Loads applicant details with technical skills, interpersonal skills, and assessment levels.
     */
    public function view($id)
    {
        if (auth()->user()->hasPermissionTo('response_read')) {
            // TODO: Move to action
            /** @var ?Responses $response */
            $response = Responses::where('id', $id)->with(['status:id,value', 'source:id,value', 'jobVacancy:id,job_id' => ['Job:id,title,designation_id'], 'remarks:id,value', 'portalName:id,value', 'hrResponse:id,job_response_id,total_experience,experience,experience_remarks,remarks,refer_by,lead_status_id,lead_status,current_location,home_location,job_change_reason_id,reason,availability,current_ctc,current_in_hand,expected_min_in_hand,expected_max_in_hand,expected_ctc,communication_skills,ready_to_relocate,employment_status,offer_in_hand' => ['user:id,name', 'leadStatus:id,value', 'jobChangeReason:id,value'], 'skillResponses' => function ($query) {
                $query->whereNull('scheduled_interview_id')->with('designation:id,name')->select(['id', 'job_response_id', 'scheduled_interview_id', 'status', 'eligible_designation', 'old_skill_level', 'attitude', 'experience', 'remarks', 'salary_justification', 'demanded_salary', 'justified_salary']);
            }, 'interviews:id,job_response_id,round,skill_interviews_status,employee_id,date,time,reason_id,remarks' => ['RejectionReason:id,value', 'employee:id,user_id,fname,mname,lname', 'interviewResponse:id,job_response_id,scheduled_interview_id,status,eligible_designation,salary_justification,demanded_salary,justified_salary,skill_level,attitude,communication_level,must_have_skills,good_to_have_skills,interpersonal_skills,experience,remarks,projects' => ['designation:id,name']]])->select(['id', 'name', 'email', 'phone', 'linked_in_url', 'skills', 'status_id', 'source_id', 'resume', 'portfolio', 'portfolio_links', 'department_id', 'sub_department_id', 'designation_id', 'job_vacancy_id', 'employment_type', 'special_remarks_id', 'other_remarks', 'portal_name_id', 'jd_match', 'applied_for', 'type', 'current_in_hand', 'expected_in_hand', 'max_expected_in_hand', 'additional_comment'])->first();
            if (is_null($response)) {
                return ApiPayload::result('error', 'Response not found, please check & retry.');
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

    // public function sendRejectionMail($id)
    // {
    //     $details = [
    //         'id' => $id
    //     ];
    //     // send all mail in the queue.
    //     $job = (new \App\Jobs\SendRejectionMail($details))
    //         ->delay(
    //             now()
    //         );
    //     dispatch($job);
    // }
    /**
     * Builds an offer letter using the applicant and submitted joining terms.
     */
    public function createOfferLetter(Request $request)
    {
        if (auth()->user()->hasPermissionTo('response_read')) {
            $response = Responses::where('id', $request->id)->first();
            if ($response) {
                $candidateTitle = $request->candidate_title;
                $candidateName = $response->name;
                $managerTitle = $request->manager_title;
                $reportingManager = $request->reporting_manager;
                $joiningDate = Carbon::parse($request->doj)->format('d F, Y');
                $offerDate = Carbon::parse($request->offer_date)->format('d F, Y');
                $fixedSalary = $request->fixed_salary;
                $designation = $request->designation;
                $probationPeriod = $request->probation_period;
                $hr = Employee::where('designation_id', config('variable.hr_designation'))->latest()->first();
                $hrManager = $hr->fullName;
                if ($request->role == 'employee') {
                    $employee = 1;
                    $intern = 0;
                } else {
                    $employee = 0;
                    $intern = 1;
                }
                $duration = $request->duration.' Months';
                $pdf = Pdf::loadView('backend.onBoardingDoc.offerLetter', compact('candidateTitle', 'candidateName', 'managerTitle', 'reportingManager', 'joiningDate', 'fixedSalary', 'hrManager', 'probationPeriod', 'designation', 'employee', 'intern', 'duration', 'offerDate'));
                $filename = 'Offer_Letter_'.$response->name.'.pdf';

                return $pdf->stream($filename);
            } else {
                return ApiPayload::result('error', 'An error occurred. Please Try Again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Builds the recruitment response listing from the submitted filters.
     */
    public function filter(Request $request)
    {
        if (auth()->user()->hasPermissionTo('response_read')) {
            $employees = Employee::working()->orderBy('fname', 'asc')->get();
            $selectedStatus = $request->status;
            $selectedSource = $request->source;
            $selectedSkill = $request->skill;
            $skills = Skill::where('status', '1')->get();
            $designations = Designation::all();
            $query = Responses::query();
            if (! empty($selectedStatus)) {
                $query->where(function ($q) use ($selectedStatus) {
                    $q->where('status_id', $selectedStatus)->orWhere('status', $selectedStatus);
                });
            }
            if (! empty($selectedSource)) {
                $query->where(function ($q) use ($selectedSource) {
                    $q->where('source_id', $selectedSource)->orWhere('source', $selectedSource);
                });
            }
            if (! empty($selectedSkill)) {
                $query->where('name', 'LIKE', '%'.$selectedSkill.'%');
            }
            $responses = $query->orderBy('created_at', 'desc')->get();
            $reasons = Dropdown::where('key', 'reason_for_rejection')->where('status', '1')->get();
            $referUsers = Responses::whereHas('user', function ($q) {
                $q->where('name', '!=', 'developer');
            })->with(['user' => function ($q) {
                $q->select('users.id', 'users.name');
            }])->get()->pluck('user')->unique('id')->filter()->sortBy('name')->values();

            return compact('responses', 'employees', 'designations', 'selectedStatus', 'selectedSource', 'selectedSkill', 'skills', 'reasons', 'referUsers');
        } else {
            return ApiPayload::result('error', 'Unauthorized Access');
        }
    }

    /**
     * Loads applicant response information for the selected vacancy.
     */
    public function vacancyResponse($id)
    {
        /** @var ?JobVacancy $vacancy */
        $vacancy = JobVacancy::where('id', $id)->select('id', 'job_id', 'vacancy')->first();
        if (is_null($vacancy)) {
            return ApiPayload::result('error', 'Vacancy record not found.');
        }
        $vacancy->load('Job:id,designation_id,title');
        $job = $vacancy->Job;
        $responses = Responses::where('job_vacancy_id', $vacancy->id)->select(['id', 'name', 'email', 'phone', 'linked_in_url', 'skills', 'resume', 'portfolio', 'created_at', 'status_id'])->with(['hrResponse:id,job_response_id', 'status:id,value', 'skillResponse:id,skill_responses.job_response_id,status,eligible_designation' => ['designation:id,name']])->get();
        $reasons = Dropdown::where('key', 'reason_for_rejection')->where('status', '1')->get();
        $employees = Employee::working()->where(function ($query) {
            $query->whereNull('resignation_date')->whereNull('last_working_date');
        })->oldest('fname')->select('id', 'fname', 'mname', 'lname')->get();
        $designations = Designation::orderBy('name', 'asc')->get();
        $skills = Skill::where('status', '1')->get();
        $interviewTypes = interviewTypes();
        $noticePeriodOptions = [0 => 'Immediate', 7 => '7 Days', 15 => '15 Days', 30 => '30 Days', 45 => '45 Days', 60 => '60 Days', 90 => '90 Days', 91 => 'More than 90 Days'];
        $experienceOptions = ['0-1' => '0 to 1 Year', '1-3' => '1 to 3 Years', '3-5' => '3 to 5 Years', '5-10' => '5 to 10 Years', '10+' => 'More than 10 Years'];

        return compact('vacancy', 'responses', 'reasons', 'employees', 'designations', 'skills', 'job', 'interviewTypes');
    }
}
