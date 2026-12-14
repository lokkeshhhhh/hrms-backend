<?php

namespace App\Http\Controllers\Api\Leaves;

use App\Http\Controllers\Api\ApiController;
use App\Services\Leaves\LeaveQuotaService;
use Illuminate\Http\Request;

final class LeaveQuotaController extends ApiController
{
    public function __construct(private readonly LeaveQuotaService $service) {}

    /**
     * Lists employee leave balances with employee and leave-type filters.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Show form to create leave quotas for employees.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Store leave quotas for selected employees and leave types.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Applies a quota reset to the affected employee balances.
     */
    public function leaveQuotaReset(Request $request)
    {
        return $this->respond($this->service->leaveQuotaReset($request));
    }

    /**
     * Loads the history of employee leave quota changes.
     */
    public function leaveQuotaLog()
    {
        return $this->respond($this->service->leaveQuotaLog());
    }

    /**
     * Builds the monthly employee leave allocation view.
     */
    public function monthlyLeaveQuota($role)
    {
        return $this->respond($this->service->monthlyLeaveQuota($role));
    }

    /**
     * Saves the selected monthly leave allocations.
     */
    public function storeMonthlyLeave(Request $request)
    {
        return $this->respond($this->service->storeMonthlyLeave($request));
    }

    /**
     * Filters leave quota history by the submitted criteria.
     */
    public function filterLogs(Request $request)
    {
        return $this->respond($this->service->filterLogs($request));
    }
}
