<?php

namespace App\Http\Controllers\Api\Hr;

use App\Actions\DeleteOrganizationRecord;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\DesignationRequest;
use App\Http\Requests\Employee\Organization\OrganizationStatusRequest;
use App\Models\Designation;
use App\Services\Hr\DesignationService;
use App\Support\ApiPagination;
use App\Support\ApiPayload;
use Illuminate\Http\Request;

final class DesignationController extends ApiController
{
    public function __construct(private readonly DesignationService $service) {}

    public function index(Request $request)
    {
        $data = $request->validate(['department_id' => 'sometimes|required|integer|min:1']);

        return ApiPayload::paginated($this->service->index(ApiPagination::fromRequest($request), $data['department_id'] ?? null));
    }

    public function create()
    {
        return ApiPayload::send($this->service->create());
    }

    public function store(DesignationRequest $request)
    {
        return ApiPayload::send(['designation' => $this->service->store($request->validated())], 'Designation added successfully.', 201);
    }

    public function edit(Designation $designation)
    {
        return ApiPayload::send(['designation' => $designation] + $this->service->create());
    }

    public function update(DesignationRequest $request, Designation $designation)
    {
        return ApiPayload::send(['designation' => $this->service->update($designation, $request->validated())], 'Designation updated successfully.');
    }

    public function toggleStatus(OrganizationStatusRequest $request)
    {
        Designation::findOrFail($request->validated('id'))->update(['status' => (int) $request->boolean('status')]);

        return ApiPayload::send(message: 'Status changed successfully.');
    }

    public function view(Designation $designation)
    {
        return ApiPayload::send(['designation' => $designation->load(['department:id,name', 'subDepartment:id,name'])]);
    }

    public function destroy(Designation $designation, DeleteOrganizationRecord $delete)
    {
        $delete($designation);

        return ApiPayload::send(message: 'Designation deleted successfully.');
    }
}
