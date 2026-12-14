<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\JobRequest;
use App\Http\Requests\JobVacancyRequest;
use App\Models\Job;
use App\Services\Recruitment\JobService;
use Illuminate\Http\Request;

final class JobController extends ApiController
{
    public function __construct(private readonly JobService $service) {}

    /**
     * Lists job postings with the recruitment type and engagement filters.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads departments and interpersonal skills for a new job posting.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a job posting and resolves its skills and designation.
     */
    public function store(JobRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Returns details for the selected job posting.
     */
    public function show(Job $job)
    {
        return $this->respond($this->service->show($job));
    }

    /**
     * Loads the posting, selected skills, and department options for editing.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Updates the posting and its skill and designation references.
     */
    public function update(JobRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the selected job posting.
     */
    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    /**
     * Changes the status of the selected job posting.
     */
    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }

    /**
     * Lists recruitment vacancies with their posting and applicant counts.
     */
    public function vacancies()
    {
        return $this->respond($this->service->vacancies());
    }

    /**
     * Opens a vacancy for the posting after checking for an existing open vacancy.
     */
    public function openVacancy(JobVacancyRequest $request)
    {
        return $this->respond($this->service->openVacancy($request));
    }

    /**
     * Records the closing date on the selected vacancy.
     */
    public function closeVacancy(Request $request)
    {
        return $this->respond($this->service->closeVacancy($request));
    }

    /**
     * Loads an existing vacancy and its posting for editing.
     */
    public function vacancyEdit($id)
    {
        return $this->respond($this->service->vacancyEdit($id));
    }

    /**
     * Saves the revised vacancy details.
     */
    public function vacancyUpdate(JobVacancyRequest $request, $id)
    {
        return $this->respond($this->service->vacancyUpdate($request, $id));
    }

    /**
     * Deletes the selected vacancy record.
     */
    public function vacancyDestroy($id)
    {
        return $this->respond($this->service->vacancyDestroy($id));
    }

    /**
     * Changes whether the vacancy is marked as critical.
     */
    public function toggleCriticalStatus(Request $request)
    {
        return $this->respond($this->service->toggleCriticalStatus($request));
    }

    /**
     * Checks approval authority, approves the position, and dispatches the approval event.
     */
    public function approvePosition(Request $request, Job $job)
    {
        return $this->respond($this->service->approvePosition($request, $job));
    }

    /**
     * Checks visibility and returns the position's approval history with its reviewers.
     */
    public function viewLogs(Request $request)
    {
        return $this->respond($this->service->viewLogs($request));
    }

    /**
     * Validates the department and loads its recruitment form options.
     */
    public function departmentData(Request $request)
    {
        return $this->respond($this->service->departmentData($request));
    }
}
