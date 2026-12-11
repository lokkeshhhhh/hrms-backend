<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Api\ApiController;
use App\Services\Project\MilestoneService;
use Illuminate\Http\Request;

final class MilestoneController extends ApiController
{
    public function __construct(private readonly MilestoneService $service) {}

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

    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    public function show(Request $request)
    {
        return $this->respond($this->service->show($request));
    }

    public function changeStatus(Request $request)
    {
        return $this->respond($this->service->changeStatus($request));
    }

    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }
}
