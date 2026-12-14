<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\BadgeService;
use Illuminate\Http\Request;

final class BadgeController extends ApiController
{
    public function __construct(private readonly BadgeService $service) {}

    /**
     * Lists badge definitions for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Returns an empty form payload for creating a badge definition.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a badge definition from the submitted data.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the badge definition for editing.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Saves changes to the selected badge definition.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Changes the status of the selected badge definition.
     */
    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }
}
