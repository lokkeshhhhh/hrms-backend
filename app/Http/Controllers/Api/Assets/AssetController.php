<?php

namespace App\Http\Controllers\Api\Assets;

use App\Http\Controllers\Api\ApiController;
use App\Services\Assets\AssetService;
use Illuminate\Http\Request;

final class AssetController extends ApiController
{
    public function __construct(private readonly AssetService $service) {}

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

    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    public function recover(Request $request)
    {
        return $this->respond($this->service->recover($request));
    }

    public function markConsumed(Request $request)
    {
        return $this->respond($this->service->markConsumed($request));
    }

    public function repairExpenses()
    {
        return $this->respond($this->service->repairExpenses());
    }

    public function createRepairExpense(Request $request)
    {
        return $this->respond($this->service->createRepairExpense($request));
    }

    public function editRepairExpenses($id)
    {
        return $this->respond($this->service->editRepairExpenses($id));
    }

    public function updateRepairExpenses(Request $request, $id)
    {
        return $this->respond($this->service->updateRepairExpenses($request, $id));
    }

    public function fetchAssetType(Request $request)
    {
        return $this->respond($this->service->fetchAssetType($request));
    }

    public function fetchAssetStock(Request $request)
    {
        return $this->respond($this->service->fetchAssetStock($request));
    }

    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }
}
