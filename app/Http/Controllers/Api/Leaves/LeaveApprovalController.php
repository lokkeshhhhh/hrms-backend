<?php

namespace App\Http\Controllers\Api\Leaves;

use App\Http\Controllers\Api\ApiController;
use App\Services\Leaves\LeaveApprovalService;
use Illuminate\Http\Request;

final class LeaveApprovalController extends ApiController
{
    public function __construct(private readonly LeaveApprovalService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function changeStatus(Request $request)
    {
        return $this->respond($this->service->changeStatus($request));
    }

    public function sanctionWfh(Request $request)
    {
        return $this->respond($this->service->sanctionWfh($request));
    }

    public function requestInfo(Request $request)
    {
        return $this->respond($this->service->requestInfo($request));
    }

    public function getCurrentQuota(Request $request)
    {
        return $this->respond($this->service->getCurrentQuota($request));
    }

    public function notifyEmployee(Request $request)
    {
        return $this->respond($this->service->notifyEmployee($request));
    }
}
