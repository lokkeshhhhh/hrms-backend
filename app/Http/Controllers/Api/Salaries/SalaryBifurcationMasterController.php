<?php

namespace App\Http\Controllers\Api\Salaries;

use App\Http\Controllers\Api\ApiController;
use App\Services\Salaries\SalaryBifurcationMasterService;
use Illuminate\Http\Request;

final class SalaryBifurcationMasterController extends ApiController
{
    public function __construct(private readonly SalaryBifurcationMasterService $service) {}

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

    public function show(int $id)
    {
        return $this->respond($this->service->show($id));
    }
}
