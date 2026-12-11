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

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(JobRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function show(Job $job)
    {
        return $this->respond($this->service->show($job));
    }

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(JobRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }

    public function vacancies()
    {
        return $this->respond($this->service->vacancies());
    }

    public function openVacancy(JobVacancyRequest $request)
    {
        return $this->respond($this->service->openVacancy($request));
    }

    public function closeVacancy(Request $request)
    {
        return $this->respond($this->service->closeVacancy($request));
    }

    public function vacancyEdit($id)
    {
        return $this->respond($this->service->vacancyEdit($id));
    }

    public function vacancyUpdate(JobVacancyRequest $request, $id)
    {
        return $this->respond($this->service->vacancyUpdate($request, $id));
    }

    public function vacancyDestroy($id)
    {
        return $this->respond($this->service->vacancyDestroy($id));
    }

    public function toggleCriticalStatus(Request $request)
    {
        return $this->respond($this->service->toggleCriticalStatus($request));
    }

    public function approvePosition(Request $request, Job $job)
    {
        return $this->respond($this->service->approvePosition($request, $job));
    }

    public function viewLogs(Request $request)
    {
        return $this->respond($this->service->viewLogs($request));
    }

    public function departmentData(Request $request)
    {
        return $this->respond($this->service->departmentData($request));
    }
}
