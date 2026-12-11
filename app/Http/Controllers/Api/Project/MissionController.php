<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Api\ApiController;
use App\Services\Project\MissionService;
use Illuminate\Http\Request;

final class MissionController extends ApiController
{
    public function __construct(private readonly MissionService $service) {}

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

    public function view()
    {
        return $this->respond($this->service->view());
    }

    public function lancers(Request $request)
    {
        return $this->respond($this->service->lancers($request));
    }

    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }

    public function changeStatus(Request $request)
    {
        return $this->respond($this->service->changeStatus($request));
    }

    public function fetchDetails(Request $request)
    {
        return $this->respond($this->service->fetchDetails($request));
    }
}
