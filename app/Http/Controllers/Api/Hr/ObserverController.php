<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\ObserverService;
use Illuminate\Http\Request;

final class ObserverController extends ApiController
{
    public function __construct(private readonly ObserverService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }
}
