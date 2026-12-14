<?php

namespace App\Http\Controllers\Api\Leaves;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\HolidayRequest;
use App\Services\Leaves\HolidayService;

final class HolidayController extends ApiController
{
    public function __construct(private readonly HolidayService $service) {}

    /**
     * Lists holiday calendar entries for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Returns an empty form payload for creating a holiday calendar entry.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a holiday calendar entry from the submitted data.
     */
    public function store(HolidayRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the holiday calendar entry for editing.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Saves changes to the selected holiday calendar entry.
     */
    public function update(HolidayRequest $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Removes the selected holiday calendar entry.
     */
    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }
}
