<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\Career\CareerChangeRequest;
use App\Http\Requests\Employee\EmployeeRecordRequest;
use App\Services\Employee\EmployeeCareerHistoryService;
use Illuminate\Http\Request;

final class EmployeeCareerHistoryController extends ApiController
{
    public function __construct(private readonly EmployeeCareerHistoryService $service) {}

    public function index(Request $request)
    {
        return $this->respond($this->service->index($request->user(), $request->routeIs('employee.view.career')));
    }

    public function store(CareerChangeRequest $request)
    {
        return $this->respond($this->service->store($request->validated(), $request->user()));
    }

    public function fetchSubDepartmentAndDesignation(EmployeeRecordRequest $request)
    {
        return $this->respond($this->service->fetchSubDepartmentAndDesignation($request->validated('id')));
    }

    public function view($id)
    {
        return $this->respond($this->service->view($id));
    }

    public function edit(CareerChangeRequest $request, $id)
    {
        return $this->respond($this->service->edit($request->validated(), $request->user(), $id));
    }

    public function mail(EmployeeRecordRequest $request)
    {
        return $this->respond($this->service->mail($request->validated('id')));
    }

    public function revokeCareer(EmployeeRecordRequest $request)
    {
        return $this->respond($this->service->revokeCareer($request->validated('id')));
    }
}
