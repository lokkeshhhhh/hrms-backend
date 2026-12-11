<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\ScheduledInterviewRequest;
use App\Services\Recruitment\ScheduledInterviewService;
use Illuminate\Http\Request;

final class ScheduledInterviewController extends ApiController
{
    public function __construct(private readonly ScheduledInterviewService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function interviews()
    {
        return $this->respond($this->service->interviews());
    }

    public function store(ScheduledInterviewRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }

    public function edit(Request $request)
    {
        return $this->respond($this->service->edit($request));
    }

    public function update(ScheduledInterviewRequest $request)
    {
        return $this->respond($this->service->update($request));
    }

    public function viewDetails($id)
    {
        return $this->respond($this->service->viewDetails($id));
    }

    public function sendMailToApplicant(Request $request)
    {
        return $this->respond($this->service->sendMailToApplicant($request));
    }

    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }
}
