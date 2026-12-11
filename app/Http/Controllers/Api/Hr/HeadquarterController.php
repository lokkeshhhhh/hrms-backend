<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\HeadquarterService;
use Illuminate\Http\Request;

final class HeadquarterController extends ApiController
{
    public function __construct(private readonly HeadquarterService $service) {}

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

    public function destroy(Request $request)
    {
        return $this->respond($this->service->destroy($request));
    }

    public function fetchFilledEmployees(Request $request)
    {
        return $this->respond($this->service->fetchFilledEmployees($request));
    }
}
