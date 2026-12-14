<?php

namespace App\Services\Recruitment;

use App\Http\Requests\SkillResponseRequest;
use App\Models\Designation;
use App\Models\Dropdown;
use App\Models\HrResponse;
use App\Models\Responses;
use App\Models\ScheduledInterview;
use App\Models\SkillResponse;
use App\Support\ApiPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SkillResponseService
{
    // ! Not in use.
    /**
     * Loads the applicant's skill assessment, designated role, and interview decision options.
     */
    public function edit($id)
    {
        $skillResponse = SkillResponse::where('job_response_id', $id)->first();
        $reasons = Dropdown::where('key', 'reason_for_rejection')->where('status', '1')->get();
        // if ($skillResponse == null) {
        //     $skillResponse = Responses::where('id', $id)->first();
        // }
        $designations = Designation::all();
        $jobResponse = Responses::where('id', $id)->first();

        return compact('skillResponse', 'designations', 'jobResponse', 'reasons');
    }

    // ! Not in use.
    /**
     * Updates the skill assessment and the related interview record.
     */
    public function update(Request $request, $id)
    {
        /** @var SkillResponse|null */
        $skillResponse = SkillResponse::where('id', $request->skill_response_id)->first();
        if (! $skillResponse) {
            if (true) {
                return response()->json(['error', 'Interview response does not exist, please check & retry.']);
            } else {
                return ApiPayload::result('message', 'Interview response does not exist, please check & retry.');
            }
        }
        $skillResponse->interview_type = $request->interview_type;
        $skillResponse->skill_level = $request->skill_level;
        $skillResponse->experience = $request->experience;
        $skillResponse->salary_justification = $request->salary_justification;
        $skillResponse->demanded_salary = $request->demanded_salary;
        $skillResponse->remarks = $request->remarks;
        $skillResponse->attitude = $request->attitude;
        $skillResponse->status = $request->status;
        $skillResponse->eligible_designation = $request->eligible_designation;
        $skillResponse->justified_salary = $request->justified_salary;
        if ($skillResponse->save()) {
            /** @var ScheduledInterview|null */
            $interview = ScheduledInterview::where('job_response_id', $skillResponse->job_response_id)->first();
            if ($interview) {
                $interview->reason_id = $request->reason_id;
                $interview->save();
            }
            if (true) {
                return response()->json(['success', 'Interview response updated successfully.']);
            } else {
                return ApiPayload::result('message', 'Interview response updated successfully.');
            }
        } elseif (true) {
            return response()->json(['error', 'Interview response could not be updated, please check & retry.']);
        } else {
            return ApiPayload::result('error', 'Interview response could not be updated, please check & retry.');
        }
    }

    /**
     * Records interview assessment results and updates the applicant's interview and HR records.
     */
    public function store(SkillResponseRequest $request)
    {
        DB::beginTransaction();
        try {
            /** @var ScheduledInterview $scheduledInterview */
            $scheduledInterview = ScheduledInterview::where('id', $request->interview_id)->first();
            /** @var SkillResponse $skillResponse */
            $skillResponse = SkillResponse::create(['job_response_id' => $scheduledInterview->job_response_id, 'scheduled_interview_id' => $scheduledInterview->id, 'status' => $request->status, 'eligible_designation' => $request->eligible_designation, 'salary_justification' => $request->salary_justification, 'justified_salary' => $request->justified_salary, 'demanded_salary' => $request->demanded_salary, 'skill_level' => $request->skill_level, 'attitude' => $request->attitude, 'communication_level' => $request->communication_level, 'must_have_skills' => $request->must_have_skills ? implode(',', $request->must_have_skills) : null, 'good_to_have_skills' => $request->good_to_have_skills ? implode(',', $request->good_to_have_skills) : null, 'interpersonal_skills' => $request->interpersonal_skills ? implode(',', $request->interpersonal_skills) : null, 'experience' => $request->experience, 'remarks' => $request->remarks, 'projects' => $this->getProjectsData($request->only(['beginner_count', 'intermediate_count', 'advanced_count', 'project_links']))]);
            $scheduledInterview->update(['reason_id' => $request->reason_id, 'status' => 2, 'skill_interviews_status' => $skillResponse->status]);
            /** @var ?HrResponse $hrResponse */
            $hrResponse = HrResponse::where('job_response_id', $skillResponse->job_response_id)->first();
            if (! is_null($hrResponse)) {
                // TODO: Get lead status values from config.
                /** @var ?int $interviewedLeadStatusId */
                $interviewedLeadStatusId = Dropdown::where('key', 'lead_status')->where('value', 'Interviewed')->value('id');
                $hrResponse->update(['lead_status_id' => $interviewedLeadStatusId]);
            }
            DB::commit();

            return response()->json(['message' => 'Interview response stored successfully.', 'status' => ucwords($skillResponse->status)]);
        } catch (\Throwable $th) {
            DB::rollBack();

            return response()->json(['message' => $th->getMessage()], $th instanceof HttpException ? $th->getStatusCode() : 500);
        }
    }

    /**
     * Builds the assessment's project-experience breakdown by skill level.
     */
    private function getProjectsData(array $request)
    {
        $allLinks = $request['project_links'] && strlen($request['project_links']) > 0 ? preg_replace('/\R+/', ',', $request['project_links']) : '';

        return ['data' => ['beginner' => ['count' => (int) $request['beginner_count'] ?? 0], 'intermediate' => ['count' => (int) $request['intermediate_count'] ?? 0], 'advanced' => ['count' => (int) $request['advanced_count'] ?? 0]], 'all_links' => strlen($allLinks) > 0 ? array_map('trim', explode(',', $allLinks)) : []];
    }

    // ! Not in use.
    /**
     * Completes the interview assessment using the saved skill response.
     */
    public function markComplete(Request $request)
    {
        $interview = ScheduledInterview::where('id', $request->id)->first();
        $skillResponse = SkillResponse::where('job_response_id', $interview->job_response_id)->latest()->first();

        return response()->json(['data' => $skillResponse]);
    }
}
