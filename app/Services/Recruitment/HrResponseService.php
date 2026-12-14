<?php

namespace App\Services\Recruitment;

use App\Enums\Employee\EmployeeStatus;
use App\Http\Requests\HrResponseRequest;
use App\Models\Dropdown;
use App\Models\HrResponse;
use App\Models\Responses;
use App\Models\User;
use App\Support\ApiPayload;

class HrResponseService
{
    /**
     * Loads the applicant, eligible reviewers, and HR response choices for recruitment.
     */
    private function getPageData()
    {
        $users = User::where('name', '!=', 'developer')->where('status', 1)->where(function ($query) {
            $query->whereDoesntHave('employee', function ($query) {
                $query->whereNotIn('status', EmployeeStatus::working())->orWhere(function ($query) {
                    $query->whereNotNull('resignation_date')->orWhereNotNull('last_working_date');
                });
            });
        })->oldest('name')->get();
        $dropdowns = Dropdown::whereIn('key', ['job_change_reason', 'lead_status'])->where('status', 1)->select(['id', 'key', 'value'])->toBase()->get();
        $jobChangeReasons = $dropdowns->where('key', 'job_change_reason')->values()->all();
        $leadStatuses = $dropdowns->where('key', 'lead_status')->values()->all();

        return compact('users', 'jobChangeReasons', 'leadStatuses');
    }

    /**
     * Loads applicant, reviewer, lead status, and offer information for a new applicant HR response.
     */
    public function create($id)
    {
        if (auth()->user()->cannot('response_hr_interview')) {
            return ApiPayload::result('error', 'Unauthorized access.');
        }
        /** @var ?Responses */
        $response = Responses::where('id', $id)->select(['id', 'name', 'phone', 'additional_comment'])->first();
        if (is_null($response)) {
            return ApiPayload::result('error', 'Record not found.');
        }
        $data = $this->getPageData();
        $users = $data['users'];
        $jobChangeReasons = $data['jobChangeReasons'];
        $leadStatuses = $data['leadStatuses'];
        $hrResponse = null;
        $hasOffer = 'No';
        $offerAmount = '';

        return compact('users', 'jobChangeReasons', 'leadStatuses', 'response', 'hrResponse', 'hasOffer', 'offerAmount');
    }

    /**
     * Loads the existing HR review with applicant details, reviewer options, and the recorded offer information.
     */
    public function edit($id)
    {
        /** @var ?Responses */
        $response = Responses::where('id', $id)->select(['id', 'name', 'phone', 'additional_comment'])->first();
        if (is_null($response)) {
            return ApiPayload::result('error', 'Record not found.');
        }
        $response->load('hrResponse');
        $data = $this->getPageData();
        $users = $data['users'];
        $jobChangeReasons = $data['jobChangeReasons'];
        $leadStatuses = $data['leadStatuses'];
        $hrResponse = $response->hrResponse;
        $hasOffer = 'No';
        $offerAmount = '';
        if ($hrResponse) {
            $dbOfferValue = $hrResponse->offer_in_hand;
            $hasOffer = $dbOfferValue && $dbOfferValue !== 'No' ? 'Yes' : 'No';
            if ($hasOffer === 'Yes' && $dbOfferValue) {
                $offerAmount = str_replace('Yes, CTC: ', '', $dbOfferValue);
            }
        }

        return compact('users', 'jobChangeReasons', 'leadStatuses', 'response', 'hrResponse', 'hasOffer', 'offerAmount');
    }

    /**
     * Records the HR review for the applicant.
     */
    public function store(HrResponseRequest $request)
    {
        try {
            HrResponse::create(['job_response_id' => $request->response_id, 'refer_by' => $request->refer_by, 'total_experience' => is_numeric($request->total_experience) ? $request->total_experience * 12 : $request->total_experience, 'experience' => is_numeric($request->experience) ? $request->experience * 12 : $request->experience, 'current_location' => $request->current_location, 'home_location' => $request->home_location, 'ready_to_relocate' => $request->ready_to_relocate, 'employment_status' => $request->employment_status, 'job_change_reason_id' => $request->job_change_reason_id, 'availability' => $request->availability, 'current_ctc' => $request->current_ctc, 'current_in_hand' => $request->current_in_hand, 'expected_ctc' => $request->expected_ctc, 'lead_status_id' => $request->lead_status_id, 'communication_skills' => $request->communication_skills, 'experience_remarks' => $request->experience_remarks, 'current_company' => $request->current_company, 'current_designation' => $request->current_designation, 'previous_company' => $request->previous_company, 'offer_in_hand' => $request->has_offer_in_hand === 'Yes' ? 'Yes, CTC: '.$request->offer_in_hand : 'No', 'remarks' => $request->remarks]);

            return ApiPayload::result('message', 'HR response stored successfully.');
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }

    /**
     * Updates the recorded HR review for the applicant.
     */
    public function update(HrResponseRequest $request, $id)
    {
        try {
            /** @var ?HrResponse */
            $hrResponse = HrResponse::where('id', $request->hr_response_id)->first();
            abort_if(is_null($hrResponse), 404, 'Record not found.');
            $hrResponse->update(['job_response_id' => $request->response_id, 'refer_by' => $request->refer_by, 'total_experience' => is_numeric($request->total_experience) ? $request->total_experience * 12 : $request->total_experience, 'experience' => is_numeric($request->experience) ? $request->experience * 12 : $request->experience, 'current_location' => $request->current_location, 'home_location' => $request->home_location, 'ready_to_relocate' => $request->ready_to_relocate, 'employment_status' => $request->employment_status, 'job_change_reason_id' => $request->job_change_reason_id, 'availability' => $request->availability, 'current_ctc' => $request->current_ctc, 'current_in_hand' => $request->current_in_hand, 'expected_ctc' => $request->expected_ctc, 'lead_status_id' => $request->lead_status_id, 'communication_skills' => $request->communication_skills, 'experience_remarks' => $request->experience_remarks, 'current_company' => $request->current_company, 'current_designation' => $request->current_designation, 'previous_company' => $request->previous_company, 'offer_in_hand' => $request->has_offer_in_hand === 'Yes' ? 'Yes, CTC: '.$request->offer_in_hand : 'No', 'remarks' => $request->remarks]);

            return ApiPayload::result('message', 'HR response updated successfully.');
        } catch (\Throwable $th) {
            return ApiPayload::exception($th);
        }
    }
}
