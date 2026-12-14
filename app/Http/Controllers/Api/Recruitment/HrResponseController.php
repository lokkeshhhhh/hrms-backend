<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\HrResponseRequest;
use App\Services\Recruitment\HrResponseService;

final class HrResponseController extends ApiController
{
    public function __construct(private readonly HrResponseService $service) {}

    /**
     * Loads applicant, reviewer, lead status, and offer information for a new applicant HR response.
     */
    public function create($id)
    {
        return $this->respond($this->service->create($id));
    }

    /**
     * Loads the existing HR review with applicant details, reviewer options, and the recorded offer information.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Records the HR review for the applicant.
     */
    public function store(HrResponseRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Updates the recorded HR review for the applicant.
     */
    public function update(HrResponseRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }
}
