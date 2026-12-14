<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\SkillResponseRequest;
use App\Services\Recruitment\SkillResponseService;
use Illuminate\Http\Request;

final class SkillResponseController extends ApiController
{
    public function __construct(private readonly SkillResponseService $service) {}

    /**
     * Loads the applicant's skill assessment, designated role, and interview decision options.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Updates the skill assessment and the related interview record.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Records interview assessment results and updates the applicant's interview and HR records.
     */
    public function store(SkillResponseRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Completes the interview assessment using the saved skill response.
     */
    public function markComplete(Request $request)
    {
        return $this->respond($this->service->markComplete($request));
    }
}
