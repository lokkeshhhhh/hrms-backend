<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\FlagService;
use Illuminate\Http\Request;

final class FlagController extends ApiController
{
    public function __construct(private readonly FlagService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    public function logs(Request $request)
    {
        return $this->respond($this->service->logs($request));
    }

    public function fetchReason(Request $request)
    {
        return $this->respond($this->service->fetchReason($request));
    }

    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }
}
