<?php

namespace App\Http\Controllers\Api\Recruitment;

use App\Http\Controllers\Api\ApiController;
use App\Services\Recruitment\InterpersonalSkillService;
use Illuminate\Http\Request;

final class InterpersonalSkillController extends ApiController
{
    public function __construct(private readonly InterpersonalSkillService $service) {}

    /**
     * Lists interpersonal skills for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Returns the new skill form payload after checking permission to create interpersonal skills.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates an interpersonal skill after checking for a duplicate name.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the interpersonal skill for editing.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Renames an interpersonal skill after checking the name is available.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Changes the status of the selected interpersonal skill.
     */
    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }
}
