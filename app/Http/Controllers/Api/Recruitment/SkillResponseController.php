<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\SkillResponseRequest;
use App\Services\Recruitment\SkillResponseService;
use Illuminate\Http\Request;

final class SkillResponseController extends ApiController
{
    public function __construct(private readonly SkillResponseService $service) {}

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function store(SkillResponseRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function markComplete(Request $request)
    {
        return $this->respond($this->service->markComplete($request));
    }
}
