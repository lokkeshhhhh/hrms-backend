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

    /**
     * Pages sub-departments for administration.
     */
    public function index(Request $request)
    {
        $data = $request->validate(['department_id' => 'sometimes|required|integer|min:1']);

        return ApiPayload::paginated($this->service->index(ApiPagination::fromRequest($request), $data['department_id'] ?? null));
    }

    /**
     * Creates a sub-department from the submitted data.
     */
    public function store(SubDepartmentRequest $request)
    {
        return ApiPayload::send(['subDepartment' => $this->service->store($request->validated())], 'Sub-department added successfully.', 201);
    }

    /**
     * Saves changes to the selected sub-department.
     */
    public function update(SubDepartmentRequest $request, SubDepartment $subDepartment)
    {
        return ApiPayload::send(['subDepartment' => $this->service->update($subDepartment, $request->validated())], 'Sub-department updated successfully.');
    }

    /**
     * Sets the selected sub-department's availability status.
     */
    public function toggleStatus(OrganizationStatusRequest $request)
    {
        SubDepartment::findOrFail($request->validated('id'))->update(['status' => (int) $request->boolean('status')]);

        return ApiPayload::send(message: 'Status changed successfully.');
    }

    /**
     * Returns the selected sub-department.
     */
    public function view(SubDepartment $subDepartment)
    {
        return ApiPayload::send(['subDepartment' => $subDepartment]);
    }

    /**
     * Removes the route-bound sub-department through the configured deletion action.
     */
    public function destroy(SubDepartment $subDepartment, DeleteOrganizationRecord $delete)
    {
        $delete($subDepartment);

        return ApiPayload::send(message: 'Sub-department deleted successfully.');
    }
}
