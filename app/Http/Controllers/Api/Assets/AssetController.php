<?php

namespace App\Http\Controllers\Api\Assets;

use App\Http\Controllers\Api\ApiController;
use App\Services\Assets\AssetService;
use Illuminate\Http\Request;

final class AssetController extends ApiController
{
    public function __construct(private readonly AssetService $service) {}

    /**
     * Lists assets already assigned to employees.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads employees and asset categories for a new asset assignment.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Assigns an inventory item to an employee.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads an assignment with the employee, asset category, and inventory type options needed to edit it.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Updates the assignment and reconciles the affected inventory stock.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Records the return of assigned equipment and updates its availability in inventory.
     */
    public function recover(Request $request)
    {
        return $this->respond($this->service->recover($request));
    }

    /**
     * Closes a consumed assignment by recording the recovered flag and date.
     */
    public function markConsumed(Request $request)
    {
        return $this->respond($this->service->markConsumed($request));
    }

    /**
     * Lists the repair expenses recorded against an asset.
     */
    public function repairExpenses()
    {
        return $this->respond($this->service->repairExpenses());
    }

    /**
     * Loads the information needed to enter a repair expense for an asset.
     */
    public function createRepairExpense(Request $request)
    {
        return $this->respond($this->service->createRepairExpense($request));
    }

    /**
     * Loads the selected asset repair expense for editing.
     */
    public function editRepairExpenses($id)
    {
        return $this->respond($this->service->editRepairExpenses($id));
    }

    /**
     * Saves revised repair expense details for the asset.
     */
    public function updateRepairExpenses(Request $request, $id)
    {
        return $this->respond($this->service->updateRepairExpenses($request, $id));
    }

    /**
     * Lists asset types for the selected inventory category.
     */
    public function fetchAssetType(Request $request)
    {
        return $this->respond($this->service->fetchAssetType($request));
    }

    /**
     * Looks up assignable stock for an asset type.
     */
    public function fetchAssetStock(Request $request)
    {
        return $this->respond($this->service->fetchAssetStock($request));
    }

    /**
     * Changes the assignment status of the selected asset.
     */
    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }
}
