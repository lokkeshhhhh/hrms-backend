<?php

namespace App\Http\Controllers\Api\Leaves;

use App\Http\Controllers\Api\ApiController;
use App\Services\Leaves\LeaveQuotaService;
use Illuminate\Http\Request;

final class LeaveQuotaController extends ApiController
{
    public function __construct(private readonly LeaveQuotaService $service) {}

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function leaveQuotaReset(Request $request)
    {
        return $this->respond($this->service->leaveQuotaReset($request));
    }

    public function leaveQuotaLog()
    {
        return $this->respond($this->service->leaveQuotaLog());
    }

    public function monthlyLeaveQuota($role)
    {
        return $this->respond($this->service->monthlyLeaveQuota($role));
    }

    public function storeMonthlyLeave(Request $request)
    {
        return $this->respond($this->service->storeMonthlyLeave($request));
    }

    public function filterLogs(Request $request)
    {
        return $this->respond($this->service->filterLogs($request));
    }
}
