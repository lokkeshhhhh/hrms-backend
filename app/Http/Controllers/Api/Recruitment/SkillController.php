<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\SkillRequest;
use App\Services\Recruitment\SkillService;
use Illuminate\Http\Request;

final class SkillController extends ApiController
{
    public function __construct(private readonly SkillService $service) {}

    /**
     * Lists recruitment skills for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads departments and skill types for a new recruitment skill.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a recruitment skill from the submitted data.
     */
    public function store(SkillRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the recruitment skill for editing.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Saves changes to the selected recruitment skill.
     */
    public function update(SkillRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the selected recruitment skill.
     */
    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    /**
     * Changes the status of the selected recruitment skill.
     */
    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }

    /**
     * Marks the selected recruitment skill as verified.
     */
    public function verifySkill(Request $request)
    {
        return $this->respond($this->service->verifySkill($request));
    }

    /**
     * Returns details for the selected recruitment skill.
     */
    public function view(int $id)
    {
        return $this->respond($this->service->view($id));
    }
}
