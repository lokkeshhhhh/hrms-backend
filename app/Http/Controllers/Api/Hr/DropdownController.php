<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\DropdownService;
use Illuminate\Http\Request;

final class DropdownController extends ApiController
{
    public function __construct(private readonly DropdownService $service) {}

    /**
     * Lists dropdown options for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads existing option groups and values for a new dropdown option.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Adds a value to the selected dropdown option group.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the option with existing dropdown groups and values for editing.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Saves changes to the selected dropdown option.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the selected dropdown option.
     */
    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    /**
     * Changes the status of the selected dropdown option.
     */
    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }
}
