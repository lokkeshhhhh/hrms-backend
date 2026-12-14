<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\ObserverService;
use Illuminate\Http\Request;

final class ObserverController extends ApiController
{
    public function __construct(private readonly ObserverService $service) {}

    /**
     * Lists model change logs for the module overview.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Returns model change logs using the submitted filters.
     */
    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }
}
