<?php

namespace App\Http\Controllers\Api\Employee;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Employee\EmployeePincodeRequest;
use App\Http\Requests\Employee\EmployeeProfilePhotoRequest;
use App\Http\Requests\Employee\EmployeeRecordRequest;
use App\Http\Requests\Employee\EmployeeWorkLocationRequest;
use App\Http\Requests\Employee\Reference\EmployeeReferencesRequest;
use App\Services\Employee\EmployeeService;
use Illuminate\Http\Request;

final class EmployeeController extends ApiController
{
    public function __construct(private readonly EmployeeService $service) {}

    public function index(Request $request)
    {
        return $this->respond($this->service->index($request->routeIs('employee.archived'), $request->user()));
    }

    public function view(int $id)
    {
        return $this->respond($this->service->view($id));
    }

    public function edit(int $id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function fetchActiveBifurcation(EmployeeReferencesRequest $request)
    {
        return $this->respond($this->service->fetchActiveBifurcation($request->validated('employee_id')));
    }

    public function pincode(EmployeePincodeRequest $request)
    {
        return $this->respond($this->service->pincode($request->validated('pincode')));
    }

    public function wfhStatusUpdate(EmployeeWorkLocationRequest $request)
    {
        return $this->respond($this->service->wfhStatusUpdate($request->validated('id'), (bool) $request->validated('status')));
    }

    public function fetchSubDepartmentAndDesignation(EmployeeRecordRequest $request)
    {
        return $this->respond($this->service->fetchSubDepartmentAndDesignation($request->validated('id')));
    }

    public function salaries(EmployeeReferencesRequest $request)
    {
        return $this->respond($this->service->salaries($request->validated('employee_id')));
    }

    public function destroyNew(int $id)
    {
        return $this->respond($this->service->destroyNew($id));
    }

    public function destroy(int $id)
    {
        return $this->respond($this->service->destroy($id));
    }

    public function updateProfile(EmployeeProfilePhotoRequest $request)
    {
        abort_if($request->validated('id') && (int) $request->validated('id') !== (int) $request->user()->id, 403);
        $this->service->updateProfile($request->user(), $request->validated('image'));

        return response()->json(['success' => true, 'message' => 'Profile picture updated successfully.']);
    }
}
