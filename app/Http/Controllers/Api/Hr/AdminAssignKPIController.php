<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Services\Hr\AdminAssignKPIService;
use Illuminate\Http\Request;

final class AdminAssignKPIController extends ApiController
{
    public function __construct(private readonly AdminAssignKPIService $service) {}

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

    public function delete($id)
    {
        return $this->respond($this->service->delete($id));
    }

    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    public function viewDetails($id)
    {
        return $this->respond($this->service->viewDetails($id));
    }

    public function fetchKpis(Request $request)
    {
        return $this->respond($this->service->fetchKpis($request));
    }

    public function filterKpis(Request $request)
    {
        return $this->respond($this->service->filterKpis($request));
    }

    public function fetchEmployees(Request $request)
    {
        return $this->respond($this->service->fetchEmployees($request));
    }
}
