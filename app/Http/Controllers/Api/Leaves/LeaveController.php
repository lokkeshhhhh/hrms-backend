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

    /**
     * Returns leave applications grouped by status alongside current balances and form filters.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads eligible leave types, employees, and discretionary holidays for a new leave application.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Checks dates and available quota before creating the leave application.
     */
    public function store(LeaveRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Returns details for the selected leave application.
     */
    public function show(Leave $leave)
    {
        return $this->respond($this->service->show($leave));
    }

    /**
     * Loads the leave application, its dates, and the discretionary holiday choices for editing.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Updates the leave application using the selected employee and date range.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Deletes the selected leave application and processes its quota adjustment where applicable.
     */
    public function destroy($id)
    {
        return $this->respond($this->service->destroy($id));
    }

    /**
     * Checks permission, duplicate approvals, and work-from-home dates before updating leave, quota, and attendance as applicable.
     */
    public function changeStatus(Request $request)
    {
        return $this->respond($this->service->changeStatus($request));
    }

    /**
     * Records that the selected leave is unsanctioned.
     */
    public function markUnsanctioned(Request $request)
    {
        return $this->respond($this->service->markUnsanctioned($request));
    }

    /**
     * Returns leave types available to the selected employee.
     */
    public function fetchEmployeeLeaveTypes(Request $request)
    {
        return $this->respond($this->service->fetchEmployeeLeaveTypes($request));
    }

    /**
     * Loads the policy displayed for the selected leave type.
     */
    public function leavePolicy()
    {
        return $this->respond($this->service->leavePolicy());
    }

    /**
     * Cancels the selected leave application.
     */
    public function cancel(Request $request)
    {
        return $this->respond($this->service->cancel($request));
    }

    /**
     * Processes the work-from-home approval and related checks.
     */
    public function sanctionWfh(Request $request)
    {
        return $this->respond($this->service->sanctionWfh($request));
    }

    /**
     * Finds the managers who can act on the leave application.
     */
    public function getManagers(Request $request)
    {
        return $this->respond($this->service->getManagers($request));
    }

    /**
     * Assigns a manager to the selected leave application.
     */
    public function assignManager(Request $request)
    {
        return $this->respond($this->service->assignManager($request));
    }

    /**
     * Returns remarks recorded against a leave application.
     */
    public function leaveRemarks(Request $request)
    {
        return $this->respond($this->service->leaveRemarks($request));
    }

    /**
     * Records a request for more information on the application.
     */
    public function requestInfo(Request $request)
    {
        return $this->respond($this->service->requestInfo($request));
    }

    /**
     * Loads the applicable current-year quota for the employee.
     */
    public function getCurrentQuota(Request $request)
    {
        return $this->respond($this->service->getCurrentQuota($request));
    }

    /**
     * Notifies the designated managers about the leave application.
     */
    public function notifyManagers(Request $request)
    {
        return $this->respond($this->service->notifyManagers($request));
    }

    /**
     * Returns leave applications matching the submitted filters.
     */
    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }

    /**
     * Returns the file attached to the leave application.
     */
    public function attachment(Leave $leave)
    {
        return $this->service->attachment($leave);
    }
}
