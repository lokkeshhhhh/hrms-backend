<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\EmployeeDocumentTypeRequest;
use App\Models\EmployeeDocumentType;
use App\Services\Employee\EmployeeDocumentTypeService;
use Illuminate\Http\Request;

final class EmployeeDocumentTypeController extends ApiController
{
    public function __construct(private readonly EmployeeDocumentTypeService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function store(EmployeeDocumentTypeRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function update(EmployeeDocumentTypeRequest $request, EmployeeDocumentType $employeeDocumentType)
    {
        return $this->respond($this->service->update($request, $employeeDocumentType));
    }

    public function toggleStatus(Request $request, EmployeeDocumentType $employeeDocumentType)
    {
        return $this->respond($this->service->toggleStatus($request, $employeeDocumentType));
    }
}
