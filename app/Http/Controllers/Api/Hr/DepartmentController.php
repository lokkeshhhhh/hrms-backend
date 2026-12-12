<?php

namespace App\Http\Controllers\Api\Hr;

use App\Actions\DeleteOrganizationRecord;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\Organization\DepartmentRequest;
use App\Http\Requests\Employee\Organization\OrganizationStatusRequest;
use App\Models\Department;
use App\Services\Hr\DepartmentService;
use App\Support\ApiPagination;
use App\Support\ApiPayload;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class DepartmentController extends ApiController
{
    public function __construct(private readonly DepartmentService $service) {}

    public function index(Request $request)
    {
        return ApiPayload::paginated($this->service->index(ApiPagination::fromRequest($request)));
    }

    public function create()
    {
        return ApiPayload::send([]);
    }

    public function store(DepartmentRequest $request)
    {
        return ApiPayload::send(['department' => $this->service->store($request->validated())], 'Department added successfully.', 201);
    }

    public function show(Department $department)
    {
        return ApiPayload::send(['department' => $this->service->show($department)]);
    }

    public function edit(Department $department)
    {
        return ApiPayload::send(['department' => $department]);
    }

    public function update(DepartmentRequest $request, Department $department)
    {
        return ApiPayload::send(['department' => $this->service->update($department, $request->validated())], 'Department updated successfully.');
    }

    public function destroy(Department $department, DeleteOrganizationRecord $delete)
    {
        $delete($department);

        return ApiPayload::send(message: 'Department deleted successfully.');
    }

    public function toggleStatus(OrganizationStatusRequest $request)
    {
        Department::findOrFail($request->validated('id'))->update(['status' => (int) $request->boolean('status')]);

        return ApiPayload::send(message: 'Status changed successfully.');
    }

    public function fetchDesignation(Request $request)
    {
        $data = $request->validate([
            'id' => ['required', 'integer', 'min:1'],
            'resource' => ['sometimes', 'required', Rule::in(['designations', 'sub-departments', 'skills', 'vacancies'])],
        ]);

        return ApiPayload::paginated($this->service->recruitmentOptions(
            Department::findOrFail($data['id']),
            $data['resource'] ?? 'designations',
            ApiPagination::fromRequest($request),
        ));
    }
}
