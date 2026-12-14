<?php

namespace App\Http\Controllers\Api\Leaves;

use App\Http\Controllers\Api\ApiController;
use App\Services\Leaves\LeaveApprovalService;
use Illuminate\Http\Request;

final class LeaveApprovalController extends ApiController
{
    public function __construct(private readonly LeaveApprovalService $service) {}

    /**
     * Groups applications by approval status and supplies the approver's quota and time log details.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Processes an approver's status decision on a leave application.
     */
    public function changeStatus(Request $request)
    {
        return $this->respond($this->service->changeStatus($request));
    }

    /**
     * Approves work from home using the applicable attendance and time log checks.
     */
    public function sanctionWfh(Request $request)
    {
        return $this->respond($this->service->sanctionWfh($request));
    }

    /**
     * Records an approver's request for more information from the employee.
     */
    public function requestInfo(Request $request)
    {
        return $this->respond($this->service->requestInfo($request));
    }

    /**
     * Returns the current-year leave quota for the employee and leave type.
     */
    public function getCurrentQuota(Request $request)
    {
        return $this->respond($this->service->getCurrentQuota($request));
    }

    /**
     * Notifies the employee about an action on their leave application.
     */
    public function notifyEmployee(Request $request)
    {
        return $this->respond($this->service->notifyEmployee($request));
    }
}
