<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\ScheduledInterviewRequest;
use App\Services\Recruitment\ScheduledInterviewService;
use Illuminate\Http\Request;

final class ScheduledInterviewController extends ApiController
{
    public function __construct(private readonly ScheduledInterviewService $service) {}

    /**
     * Groups today's, upcoming, past, and incomplete interviews for the scheduling page.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Returns the interviews available to the signed-in interviewer.
     */
    public function interviews()
    {
        return $this->respond($this->service->interviews());
    }

    /**
     * Schedules an interview and updates the applicant's recruitment record.
     */
    public function store(ScheduledInterviewRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Updates the interview status and the applicant's HR response when applicable.
     */
    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }

    /**
     * Loads the scheduled interview for editing.
     */
    public function edit(Request $request)
    {
        return $this->respond($this->service->edit($request));
    }

    /**
     * Updates the interview schedule and related applicant records.
     */
    public function update(ScheduledInterviewRequest $request)
    {
        return $this->respond($this->service->update($request));
    }

    /**
     * Loads the applicant, posting, and assessment details for an interview.
     */
    public function viewDetails($id)
    {
        return $this->respond($this->service->viewDetails($id));
    }

    /**
     * Queues an interview email for the selected applicant.
     */
    public function sendMailToApplicant(Request $request)
    {
        return $this->respond($this->service->sendMailToApplicant($request));
    }

    /**
     * Filters interviews by date and assessment completion.
     */
    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }
}
