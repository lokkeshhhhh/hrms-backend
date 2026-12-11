<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\SkillRequest;
use App\Services\Recruitment\SkillService;
use Illuminate\Http\Request;

final class SkillController extends ApiController
{
    public function __construct(private readonly SkillService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(SkillRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(SkillRequest $request, $id)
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

    public function verifySkill(Request $request)
    {
        return $this->respond($this->service->verifySkill($request));
    }

    public function view(int $id)
    {
        return $this->respond($this->service->view($id));
    }
}
