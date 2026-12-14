<?php

namespace App\Http\Controllers\Api\Assets;

use App\Http\Controllers\Api\ApiController;
use App\Services\Assets\AssetTypeService;
use Illuminate\Http\Request;

final class AssetTypeController extends ApiController
{
    public function __construct(private readonly AssetTypeService $service) {}

    /**
     * Lists the asset types and employee choices used in inventory management.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads asset categories for a new asset type.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Adds an asset type to the inventory catalogue.
     */
    public function store(Request $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Loads the asset type for editing.
     */
    public function edit($id)
    {
        return $this->respond($this->service->edit($id));
    }

    /**
     * Saves changes to the selected asset type.
     */
    public function update(Request $request, $id)
    {
        return $this->respond($this->service->update($request, $id));
    }

    /**
     * Changes the status of the selected asset type.
     */
    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }

    /**
     * Returns the asset code generated for the supplied type information.
     */
    public function fetchAssetCode(Request $request)
    {
        return $this->respond($this->service->fetchAssetCode($request));
    }

    /**
     * Adds incoming stock under the selected inventory type.
     */
    public function stockIn(Request $request)
    {
        return $this->respond($this->service->stockIn($request));
    }

    /**
     * Lists inventory stock for the selected asset type.
     */
    public function fetchStockList(Request $request)
    {
        return $this->respond($this->service->fetchStockList($request));
    }

    /**
     * Marks the selected inventory item as repaired.
     */
    public function markRepaired(Request $request)
    {
        return $this->respond($this->service->markRepaired($request));
    }

    /**
     * Saves changes to an individual stock record.
     */
    public function updateStockDetails(Request $request)
    {
        return $this->respond($this->service->updateStockDetails($request));
    }

    /**
     * Builds the information required to assign stock to an employee.
     */
    public function assignAsset(Request $request)
    {
        return $this->respond($this->service->assignAsset($request));
    }
}
