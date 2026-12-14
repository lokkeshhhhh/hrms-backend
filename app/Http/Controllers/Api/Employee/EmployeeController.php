<?php

namespace App\Http\Controllers\Api\Employee;

use App\Enums\Permission;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\EmployeeDirectoryRequest;
use App\Http\Requests\Employee\EmployeePincodeRequest;
use App\Http\Requests\Employee\EmployeeProfilePhotoRequest;
use App\Http\Requests\Employee\EmployeeWorkLocationRequest;
use App\Http\Requests\Employee\OrganizationOptionsRequest;
use App\Http\Requests\Employee\Reference\EmployeeReferencesRequest;
use App\Services\Employee\EmployeeService;
use App\Support\ApiPagination;
use App\Support\ApiPayload;
use Illuminate\Http\Request;

final class EmployeeController extends ApiController
{
    public function __construct(private readonly EmployeeService $service) {}

    /**
     * Returns one paginated employee directory group and checks archive permission for the archived group.
     */
    public function index(EmployeeDirectoryRequest $request)
    {
        $group = $request->validated('group', 'all');
        abort_if($group === 'archived' && ! $request->user()->can(Permission::EmployeeArchiveView->value), 403);

        return ApiPayload::paginated($this->service->index($group, ApiPagination::fromRequest($request)), ['group' => $group]);
    }

    /**
     * Returns the employee profile and includes ID previews only for callers with edit permissions.
     */
    public function view(Request $request, int $id)
    {
        $includeIdPreview = $request->user()->can([
            Permission::EmployeeProfileEditView->value,
            Permission::EmployeeUpdate->value,
        ]);

        return $this->respond($this->service->view($id, $includeIdPreview));
    }

    /**
     * Pages the employee's salary structures in effective-date order, newest first.
     */
    public function fetchActiveBifurcation(EmployeeReferencesRequest $request)
    {
        return ApiPayload::paginated($this->service->fetchActiveBifurcation($request->validated('employee_id'), ApiPagination::fromRequest($request)));
    }

    /**
     * Looks up the supplied postal PIN using the postal code API.
     */
    public function pincode(EmployeePincodeRequest $request)
    {
        return $this->respond($this->service->pincode($request->validated('pincode')));
    }

    /**
     * Updates remote eligibility for a linked employee and checks office capacity when returning on-site.
     */
    public function wfhStatusUpdate(EmployeeWorkLocationRequest $request)
    {
        $this->service->wfhStatusUpdate($request->validated('id'), (bool) $request->validated('status'));

        return ApiPayload::send(message: 'Work location updated successfully.');
    }

    /**
     * Returns organization field options and checks additional permissions for inactive records and designation lookups.
     */
    public function organizationOptions(OrganizationOptionsRequest $request)
    {
        $actor = $request->user();
        $resource = $request->validated('resource', 'sub-departments');
        $includeInactive = $request->boolean('include_inactive');
        abort_if($includeInactive && ! $actor->can(Permission::EmployeeCareerLookupsView->value), 403);
        abort_if($resource === 'designations' && ! $actor->canAny([
            Permission::EmployeeOrganizationView->value, Permission::EmployeeCareerLookupsView->value,
        ]), 403);

        return ApiPayload::paginated($this->service->organizationOptions(
            $request->validated('id'),
            $resource,
            $includeInactive,
            ApiPagination::fromRequest($request),
        ));
    }

    /**
     * Pages the employee's salary history with amounts, processing status, and payment dates.
     */
    public function salaries(EmployeeReferencesRequest $request)
    {
        return ApiPayload::paginated($this->service->salaries($request->validated('employee_id'), ApiPagination::fromRequest($request)));
    }

    /**
     * Soft-deletes an unused onboarding record only while no user account is linked to it.
     */
    public function destroyNew(int $id)
    {
        return $this->respond($this->service->destroyNew($id));
    }

    /**
     * Soft-deletes the selected employee record under the directory removal action.
     */
    public function destroy(int $id)
    {
        return $this->respond($this->service->destroy($id));
    }

    /**
     * Allows the signed-in user to replace their own profile picture.
     */
    public function updateProfile(EmployeeProfilePhotoRequest $request)
    {
        abort_if($request->validated('id') && (int) $request->validated('id') !== (int) $request->user()->id, 403);
        $this->service->updateProfile($request->user(), $request->validated('image'));

        return ApiPayload::send(message: 'Profile picture updated successfully.');
    }
}
