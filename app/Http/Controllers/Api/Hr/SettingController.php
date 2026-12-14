<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\SettingService;
use Illuminate\Http\Request;

final class SettingController extends ApiController
{
    public function __construct(private readonly SettingService $service) {}

    /**
     * Lists the general application settings available through HR administration.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Returns the new application setting form payload, which has no server-provided options.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Creates a general application setting and rejects keys reserved for employee policies.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads a general application setting for editing after confirming it is outside the employee policy namespace.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Updates the key and value of a general application setting and enforces the employee policy namespace.
     */
    public function update(Request $request)
    {
        return $this->respond($this->service->update($request));
    }
}
