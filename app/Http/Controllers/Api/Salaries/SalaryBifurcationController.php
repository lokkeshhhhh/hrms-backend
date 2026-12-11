<?php

namespace App\Http\Controllers\Api\Salaries;

use App\Http\Controllers\Api\ApiController;
use App\Services\Salaries\SalaryBifurcationService;
use Illuminate\Http\Request;

final class SalaryBifurcationController extends ApiController
{
    public function __construct(private readonly SalaryBifurcationService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function createForEmployee(Request $request)
    {
        return $this->respond($this->service->createForEmployee($request));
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

    public function fetchSalary(Request $request)
    {
        return $this->respond($this->service->fetchSalary($request));
    }

    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }
}
