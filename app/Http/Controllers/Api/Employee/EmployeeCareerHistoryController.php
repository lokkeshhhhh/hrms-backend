<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Api\ApiController;
use App\Services\Employee\EmployeeCareerHistoryService;
use Illuminate\Http\Request;

final class EmployeeCareerHistoryController extends ApiController
{
    public function __construct(private readonly EmployeeCareerHistoryService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function fetchSubDepartmentAndDesignation(Request $request)
    {
        return $this->respond($this->service->fetchSubDepartmentAndDesignation($request));
    }

    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    public function edit(Request $request, $id)
    {
        return $this->respond($this->service->edit($request, $id));
    }

    public function mail(Request $request)
    {
        return $this->respond($this->service->mail($request));
    }

    public function revokeCareer(Request $request)
    {
        return $this->respond($this->service->revokeCareer($request));
    }
}
