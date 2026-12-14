<?php

namespace App\Services\Recruitment;

use App\Events\PositionApproved;
use App\Events\PositionCreated;
use App\Events\PositionUpdated;
use App\Http\Requests\JobRequest;
use App\Http\Requests\JobVacancyRequest;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Dropdown;
use App\Models\InterpersonalSkill;
use App\Models\Job;
use App\Models\JobApprovalLog;
use App\Models\JobVacancy;
use App\Models\Skill;
use App\Models\SubDepartment;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class JobService
{
    /**
     * Lists job postings with the recruitment type and engagement filters.
     *
     * @return Response
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('job.read')) {
            $jobs = Job::withCount('openVacancy', 'vacancies')->with('designation:id,name')->latest('status')->latest('updated_at')->get();
            $types = JobVacancy::$types;
            $engagementOptions = Dropdown::where('key', 'job_engagement_type')->where('status', 1)->pluck('value', 'id');

            return compact('jobs', 'types', 'engagementOptions');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads departments and interpersonal skills for a new job posting.
     *
     * @return Response
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('job.create')) {
            $departments = Department::select('name', 'id')->where('status', 1)->get();
            $interpersonalSkills = InterpersonalSkill::where('status', 1)->select('id', 'name')->get();

            return compact('departments', 'interpersonalSkills');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Creates a job posting and resolves its skills and designation.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(JobRequest $request)
    {
        if (auth()->user()->hasPermissionTo('job.create')) {
            $isAdmin = auth()->user()->hasRole('admin');
            $skills = Skill::where('department', $request->department_id)->get();
            $skillNames = $skills->pluck('name')->map(function ($name) {
                return strtolower($name);
            })->toArray();
            $existingMustHaveSkillIds = $skills->where('type', 1)->pluck('id')->toArray();
            $existingGoodToHaveSkillIds = $skills->where('type', 2)->pluck('id')->toArray();
            $mustHaveSkills = [];
            $goodToHaveSkills = [];
            foreach ($request->must_have_skills as $skill) {
                if (! in_array($skill, $existingMustHaveSkillIds) && ! in_array(strtolower($skill), $skillNames)) {
                    $newSkill = Skill::create(['department' => $request->department_id, 'name' => $skill, 'type' => 1, 'is_verified' => $isAdmin]);
                    array_push($mustHaveSkills, $newSkill->id);
                } else {
                    array_push($mustHaveSkills, $skill);
                }
            }
            foreach ($request->good_to_have_skills ?: [] as $skill) {
                if (! in_array($skill, $existingGoodToHaveSkillIds) && ! in_array(strtolower($skill), $skillNames)) {
                    $newSkill = Skill::create(['department' => $request->department_id, 'name' => $skill, 'type' => 2, 'is_verified' => $isAdmin]);
                    array_push($goodToHaveSkills, $newSkill->id);
                } else {
                    array_push($goodToHaveSkills, $skill);
                }
            }
            $designation = Designation::where('id', $request->designation_id)->pluck('name');
            $interpersonalSkills = implode(',', $request->interpersonal_skills);
            $slugContent = $request->title ?: $designation->first();
            $mustHaveSkills = implode(',', $mustHaveSkills);
            $goodToHaveSkills = implode(',', $goodToHaveSkills);
            $job = new Job(['department_id' => $request->department_id, 'sub_department_id' => $request->sub_department_id, 'designation_id' => $request->designation_id, 'title' => $request->title, 'slug' => Str::slug($slugContent), 'min_experience' => $request->min_experience, 'max_experience' => $request->max_experience, 'description' => $request->description, 'responsibilities' => $request->responsibilities, 'must_have_skills' => strlen($mustHaveSkills) > 0 ? $mustHaveSkills : null, 'good_to_have_skills' => strlen($goodToHaveSkills) > 0 ? $goodToHaveSkills : null, 'interpersonal_skills' => strlen($interpersonalSkills) > 0 ? $interpersonalSkills : null]);
            if ($job->save()) {
                PositionCreated::dispatch($job);

                return ApiPayload::result('message', 'Position created successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns details for the selected job posting.
     *
     * @return Response
     */
    public function show(Job $job)
    {
        return ['job' => $job->load('department', 'designation', 'vacancy')];
    }

    /**
     * Loads the posting, selected skills, and department options for editing.
     *
     * @param  Job  $job
     * @return Response
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('job.update')) {
            $job = Job::where('id', $id)->first();
            $departments = Department::select('name', 'id')->where('status', 1)->with('designations', 'subDepartments')->get();
            $interpersonalSkills = InterpersonalSkill::where('status', 1)->select('id', 'name')->get();
            $selectedSkills = [
                'must_have' => array_values(array_filter(explode(',', $job->must_have_skills ?? ''))),
                'good_to_have' => array_values(array_filter(explode(',', $job->good_to_have_skills ?? ''))),
                'interpersonal' => array_values(array_filter(explode(',', $job->interpersonal_skills ?? ''))),
            ];

            return compact('job', 'departments', 'interpersonalSkills', 'selectedSkills');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Updates the posting and its skill and designation references.
     *
     * @param  Request  $request
     * @param  Job  $job
     * @return Response
     */
    public function update(JobRequest $request, $id)
    {
        if (auth()->user()->hasPermissionTo('job.update')) {
            /** @var Job|null */
            $job = Job::where('id', $id)->first();
            if (is_null($job)) {
                return ApiPayload::result('error', 'Position not found.');
            }
            $skills = Skill::where('department', $request->department_id)->get();
            $skillNames = $skills->pluck('name')->map(function ($name) {
                return strtolower($name);
            })->toArray();
            $isAdmin = auth()->user()->hasRole('admin');
            $existingMustHaveSkillIds = $skills->where('type', 1)->pluck('id')->toArray();
            $existingGoodToHaveSkillIds = $skills->where('type', 2)->pluck('id')->toArray();
            $goodToHaveSkills = [];
            $mustHaveSkills = [];
            foreach ($request->must_have_skills as $skill) {
                if (! in_array($skill, $existingMustHaveSkillIds) && ! in_array(strtolower($skill), $skillNames)) {
                    $newSkill = Skill::create(['department' => $request->department_id, 'name' => $skill, 'type' => 1, 'is_verified' => $isAdmin]);
                    array_push($mustHaveSkills, $newSkill->id);
                } else {
                    array_push($mustHaveSkills, $skill);
                }
            }
            foreach ($request->good_to_have_skills ?: [] as $skill) {
                if (! in_array($skill, $existingGoodToHaveSkillIds) && ! in_array(strtolower($skill), $skillNames)) {
                    $newSkill = Skill::create(['department' => $request->department_id, 'name' => $skill, 'type' => 2, 'is_verified' => $isAdmin]);
                    array_push($goodToHaveSkills, $newSkill->id);
                } else {
                    array_push($goodToHaveSkills, $skill);
                }
            }
            $mustHaveSkills = implode(',', $mustHaveSkills);
            $goodToHaveSkills = implode(',', $goodToHaveSkills);
            $designation = Designation::where('id', $request->designation_id)->pluck('name');
            $interpersonalSkills = implode(',', $request->interpersonal_skills);
            $slugContent = $request->title ?: $designation->first();
            $job->department_id = $request->department_id;
            $job->sub_department_id = $request->sub_department_id;
            $job->designation_id = $request->designation_id;
            $job->title = $request->title;
            $job->slug = Str::slug($slugContent);
            $job->min_experience = $request->min_experience;
            $job->max_experience = $request->max_experience;
            $job->description = $request->description;
            $job->responsibilities = $request->responsibilities;
            $job->must_have_skills = strlen($mustHaveSkills) > 0 ? $mustHaveSkills : null;
            $job->good_to_have_skills = strlen($goodToHaveSkills) > 0 ? $goodToHaveSkills : null;
            $job->interpersonal_skills = strlen($interpersonalSkills) > 0 ? $interpersonalSkills : null;
            if ($job->save()) {
                PositionUpdated::dispatch($job);

                return ApiPayload::result('message', 'Position updated successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Removes the selected job posting.
     *
     * @param  Job  $job
     * @return Response
     */
    public function destroy($id)
    {
        try {
            abort_if(auth()->user()->cannot('job.delete'), 403, 'Unauthorized action.');
            /** @var ?Job */
            $job = Job::where('id', $id)->first();
            abort_if(is_null($job), 404, 'Record not found.');
            $job->loadCount('vacancies');
            abort_if($job->vacancies_count > 0, 400, 'Position cannot be deleted as one or more vacancies exist for this job.');
            $job->delete();

            return ApiPayload::result('message', 'Position deleted successfully.');
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    /**
     * Changes the status of the selected job posting.
     */
    public function toggleStatus(Request $request)
    {
        try {
            abort_if(auth()->user()->cannot('job.update'), 403, 'Unauthorized action.');
            /** @var ?Job */
            $job = Job::where('id', $request->id)->first();
            abort_if(is_null($job), 404, 'Record not found.');
            $job->status = ! $job->status;
            $job->save();

            return response()->json(['message' => 'Status updated successfully.']);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage()], $th instanceof HttpException ? $th->getStatusCode() : 500);
        }
    }

    /**
     * Lists recruitment vacancies with their posting and applicant counts.
     */
    public function vacancies()
    {
        // $vacancies = JobVacancy::orderBy('deadline', 'asc')->get();
        $vacancies = JobVacancy::with(['Job:id,designation_id,title,min_experience,max_experience' => ['designation:id,name']])->withCount(['allResponses', 'responsesOnHold', 'responsesHired'])->get();
        $vacancyTypes = JobVacancy::$types;
        $openVacancies = $vacancies->whereNull('closed_on')->sortByDesc('opened_on')->sortByDesc('is_critical')->all();
        $closedVacancies = $vacancies->whereNotNull('closed_on')->sortByDesc('closed_on')->sortByDesc('is_critical')->sortByDesc('opened_on')->all();

        return compact('openVacancies', 'closedVacancies', 'vacancyTypes');
    }

    /**
     * Opens a vacancy for the posting after checking for an existing open vacancy.
     */
    public function openVacancy(JobVacancyRequest $request)
    {
        try {
            /** @var bool $existingVacancy */
            $existingVacancy = JobVacancy::where('job_id', $request->job_id)->where('closed_on', null)->exists();
            abort_if($existingVacancy, 400, 'A vacancy against this position is already open, please check.');
            $vacancy = new JobVacancy(['job_id' => $request->job_id, 'vacancy' => $request->vacancy, 'location' => $request->location, 'job_engagement_type_id' => $request->engagement, 'types' => implode(',', $request->types), 'opened_on' => Carbon::now(), 'min_ctc' => $request->min_ctc, 'max_ctc' => $request->max_ctc, 'deadline' => $request->deadline, 'is_critical' => $request->is_critical]);
            $vacancy->save();

            return response()->json(['message' => 'Vacancy opened successfully.']);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage()], $th instanceof HttpException ? $th->getStatusCode() : 500);
        }
    }

    /**
     * Records the closing date on the selected vacancy.
     */
    public function closeVacancy(Request $request)
    {
        try {
            /** @var ?JobVacancy */
            $vacancy = JobVacancy::where('id', $request->id)->first();
            abort_if(is_null($vacancy), 404, 'Record not found.');
            $vacancy->update(['closed_on' => now()]);

            return response()->json(['message' => 'Vacancy closed successfully.']);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage()], $th instanceof HttpException ? $th->getStatusCode() : 500);
        }
    }

    /**
     * Loads an existing vacancy and its posting for editing.
     */
    public function vacancyEdit($id)
    {
        /** @var ?JobVacancy */
        $vacancy = JobVacancy::where('id', $id)->with(['Job:id,title,designation_id' => ['designation:id,name']])->first();
        if (is_null($vacancy)) {
            return ApiPayload::result('error', 'Vacancy not found, please check & retry.');
        }
        $types = JobVacancy::$types;
        $engagementOptions = Dropdown::where('key', 'job_engagement_type')->where('status', 1)->pluck('value', 'id');

        return compact('vacancy', 'engagementOptions', 'types');
    }

    /**
     * Saves the revised vacancy details.
     */
    public function vacancyUpdate(JobVacancyRequest $request, $id)
    {
        try {
            /** @var ?JobVacancy */
            $vacancy = JobVacancy::where('id', $request->id)->first();
            abort_if(is_null($vacancy), 404, 'Record not found.');
            $vacancy->vacancy = $request->vacancy;
            $vacancy->location = $request->location;
            $vacancy->min_ctc = $request->min_ctc;
            $vacancy->max_ctc = $request->max_ctc;
            $vacancy->types = implode(',', $request->types);
            $vacancy->job_engagement_type_id = $request->engagement;
            $vacancy->deadline = $request->deadline;
            $vacancy->is_critical = $request->is_critical;
            $vacancy->save();

            return ApiPayload::result('message', 'Vacancy updated successfully.');
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    /**
     * Deletes the selected vacancy record.
     */
    public function vacancyDestroy($id)
    {
        try {
            abort_if(auth()->user()->cannot('vacancy.delete'), 403, 'Unauthorized action.');
            /** @var ?JobVacancy $vacancy */
            $vacancy = JobVacancy::where('id', $id)->first();
            abort_if(is_null($vacancy), 404, 'Record not found.');
            $vacancy->loadCount('Responses');
            abort_if($vacancy->responses_count > 0, 400, 'Cannot delete vacancy as there are responses linked to it.');
            $vacancy->delete();

            return ApiPayload::result('message', 'Vacancy deleted successfully.');
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    /**
     * Changes whether the vacancy is marked as critical.
     */
    public function toggleCriticalStatus(Request $request)
    {
        try {
            /** @var ?JobVacancy */
            $vacancy = JobVacancy::where('id', $request->id)->first();
            abort_if(is_null($vacancy), 404, 'Record does not exist.');
            if (is_null($vacancy)) {
                return response()->json(['message' => 'Record does not exist.'], 404);
            }
            $vacancy->update(['is_critical' => ! $vacancy->is_critical]);

            return response()->json(['message' => 'Vacancy critical status updated successfully.', 'updated_to' => $vacancy->is_critical]);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage()], $th instanceof HttpException ? $th->getStatusCode() : 500);
        }
    }

    /**
     * Sets approval status of a given job/position to true.
     */
    public function approvePosition(Request $request, Job $job)
    {
        if (auth()->user()->cannot('job.approve_position')) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }
        $job->update(['approval_status' => true]);
        PositionApproved::dispatch($job);

        return response()->json(['message' => 'Position approved successfully.']);
    }

    /**
     * Checks visibility and returns the position's approval history with its reviewers.
     */
    public function viewLogs(Request $request)
    {
        if (auth()->user()->cannot('job.view_logs')) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }
        $jobApprovalLogs = JobApprovalLog::where('job_id', $request->id)->with(['job:id,title,designation_id' => ['designation:id,name'], 'user:id,name'])->get();

        return response()->json(['data' => $jobApprovalLogs]);
    }

    /**
     * Validates the department and loads its recruitment form options.
     */
    public function departmentData(Request $request)
    {
        /** @var bool $invalidDepartment */
        $invalidDepartment = Department::where('id', $request->id)->where('status', 1)->doesntExist();
        if ($invalidDepartment) {
            return response()->json(['message' => 'Invalid department selected, please check & retry.'], 400);
        }
        $skills = Skill::where('department', $request->id)->where('status', 1)->select('id', 'name', 'type')->get();
        $subDepartments = SubDepartment::where('department_id', $request->id)->where('status', 1)->select('id', 'name')->get();
        $designations = Designation::where('department_id', $request->id)->where('status', 1)->select('id', 'name')->get();
        $mustHaveSkills = $skills->where('type', 1)->values()->all();
        $goodToHaveSkills = $skills->where('type', 2)->values()->all();

        return response()->json(compact('subDepartments', 'designations', 'mustHaveSkills', 'goodToHaveSkills'));
    }
}
