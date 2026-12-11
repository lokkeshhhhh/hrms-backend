<?php

namespace App\Http\Controllers\Api\Leaves;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\LeaveRequest;
use App\Models\Leave;
use App\Services\Leaves\LeaveService;
use Illuminate\Http\Request;

final class LeaveController extends ApiController
{
    public function __construct(private readonly LeaveService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(LeaveRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function show(Leave $leave)
    {
        return $this->respond($this->service->show($leave));
    }

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    public function changeStatus(Request $request)
    {
        return $this->respond($this->service->changeStatus($request));
    }

    public function markUnsanctioned(Request $request)
    {
        return $this->respond($this->service->markUnsanctioned($request));
    }

    public function fetchEmployeeLeaveTypes(Request $request)
    {
        return $this->respond($this->service->fetchEmployeeLeaveTypes($request));
    }

    public function leavePolicy()
    {
        return $this->respond($this->service->leavePolicy());
    }

    public function cancel(Request $request)
    {
        return $this->respond($this->service->cancel($request));
    }

    public function sanctionWfh(Request $request)
    {
        return $this->respond($this->service->sanctionWfh($request));
    }

    public function getManagers(Request $request)
    {
        return $this->respond($this->service->getManagers($request));
    }

    public function assignManager(Request $request)
    {
        return $this->respond($this->service->assignManager($request));
    }

    public function leaveRemarks(Request $request)
    {
        return $this->respond($this->service->leaveRemarks($request));
    }

    public function requestInfo(Request $request)
    {
        return $this->respond($this->service->requestInfo($request));
    }

    public function getCurrentQuota(Request $request)
    {
        return $this->respond($this->service->getCurrentQuota($request));
    }

    public function notifyManagers(Request $request)
    {
        return $this->respond($this->service->notifyManagers($request));
    }

    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }

    public function attachment(Leave $leave)
    {
        return $this->service->attachment($leave);
    }
}
