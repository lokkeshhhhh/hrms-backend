<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Api\ApiController;
use App\Services\Project\ProjectExpenseService;
use Illuminate\Http\Request;

final class ProjectExpenseController extends ApiController
{
    public function __construct(private readonly ProjectExpenseService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function filterProjectExpenses(Request $request)
    {
        return $this->respond($this->service->filterProjectExpenses($request));
    }

    public function projectExpense($id)
    {
        return $this->respond($this->service->projectExpense($id));
    }

    public function changeStatus(Request $request)
    {
        return $this->respond($this->service->changeStatus($request));
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function edit(int $id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(Request $request, int $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function delete(int $id)
    {
        return $this->respond($this->service->delete($id));
    }
}
