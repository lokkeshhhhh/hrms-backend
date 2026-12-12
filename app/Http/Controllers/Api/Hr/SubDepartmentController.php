<?php

namespace App\Http\Controllers\Api\Hr;

use App\Actions\DeleteOrganizationRecord;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\Organization\OrganizationStatusRequest;
use App\Http\Requests\Employee\Organization\SubDepartmentRequest;
use App\Models\SubDepartment;
use App\Services\Hr\SubDepartmentService;
use App\Support\ApiPagination;
use App\Support\ApiPayload;
use Illuminate\Http\Request;

final class SubDepartmentController extends ApiController
{
    public function __construct(private readonly SubDepartmentService $service) {}

    public function index(Request $request)
    {
        $data = $request->validate(['department_id' => 'sometimes|required|integer|min:1']);

        return ApiPayload::paginated($this->service->index(ApiPagination::fromRequest($request), $data['department_id'] ?? null));
    }

    public function create()
    {
        return ApiPayload::send($this->service->create());
    }

    public function store(SubDepartmentRequest $request)
    {
        return ApiPayload::send(['subDepartment' => $this->service->store($request->validated())], 'Sub-department added successfully.', 201);
    }

    public function edit(SubDepartment $subDepartment)
    {
        return ApiPayload::send(['subDepartment' => $subDepartment] + $this->service->create());
    }

    public function update(SubDepartmentRequest $request, SubDepartment $subDepartment)
    {
        return ApiPayload::send(['subDepartment' => $this->service->update($subDepartment, $request->validated())], 'Sub-department updated successfully.');
    }

    public function toggleStatus(OrganizationStatusRequest $request)
    {
        SubDepartment::findOrFail($request->validated('id'))->update(['status' => (int) $request->boolean('status')]);

        return ApiPayload::send(message: 'Status changed successfully.');
    }

    public function view(SubDepartment $subDepartment)
    {
        return ApiPayload::send(['subDepartment' => $subDepartment]);
    }

    public function destroy(SubDepartment $subDepartment, DeleteOrganizationRecord $delete)
    {
        $delete($subDepartment);

        return ApiPayload::send(message: 'Sub-department deleted successfully.');
    }
}
