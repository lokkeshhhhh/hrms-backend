<?php

namespace App\Http\Controllers\Api\Assets;

use App\Http\Controllers\Api\ApiController;
use App\Services\Assets\AssetTypeService;
use Illuminate\Http\Request;

final class AssetTypeController extends ApiController
{
    public function __construct(private readonly AssetTypeService $service) {}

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

    public function toggleStatus(Request $request)
    {
        return $this->respond($this->service->toggleStatus($request));
    }

    public function fetchAssetCode(Request $request)
    {
        return $this->respond($this->service->fetchAssetCode($request));
    }

    public function stockIn(Request $request)
    {
        return $this->respond($this->service->stockIn($request));
    }

    public function fetchStockList(Request $request)
    {
        return $this->respond($this->service->fetchStockList($request));
    }

    public function markRepaired(Request $request)
    {
        return $this->respond($this->service->markRepaired($request));
    }

    public function updateStockDetails(Request $request)
    {
        return $this->respond($this->service->updateStockDetails($request));
    }

    public function assignAsset(Request $request)
    {
        return $this->respond($this->service->assignAsset($request));
    }
}
