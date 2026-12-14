<?php

namespace App\Services\Assets;

use App\Models\Asset;
use App\Models\AssetStock;
use App\Models\AssetType;
use App\Models\Dropdown;
use App\Models\Employee;
use App\Support\ApiPayload;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AssetTypeService
{
    /**
     * Lists the asset types and employee choices used in inventory management.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('asset_type_read')) {
            $assetTypes = AssetType::orderBy('category_id', 'asc')->get();
            $employees = Employee::working()->orderBy('fname', 'asc')->get();

            return compact('assetTypes', 'employees');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads asset categories for a new asset type.
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('asset_type_create')) {
            $assetCategories = Dropdown::where('key', 'asset_type_category')->where('status', '1')->orderBy('value', 'asc')->get();

            return compact('assetCategories');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Adds an asset type to the inventory catalogue.
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('asset_type_create')) {
            $assetType = new AssetType(['category_id' => $request->category_id, 'brand' => $request->brand, 'model' => $request->model, 'configuration' => $request->configuration, 'worth' => $request->worth, 'is_consumable' => $request->is_consumable ?? 0, 'terms_and_condition' => $request->terms_and_condition]);
            if ($assetType->save()) {
                return ApiPayload::result('message', 'Asset Type Created Successfully');
            } else {
                return ApiPayload::result('error', 'An Error Occurred. Please Try Again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads the asset type for editing.
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('asset_type_update')) {
            $assetType = AssetType::find($id);
            $assetCategories = Dropdown::where('key', 'asset_type_category')->where('status', '1')->orderBy('value', 'asc')->get();

            return compact('assetType', 'assetCategories');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Saves changes to the selected asset type.
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('asset_type_update')) {
            $assetType = AssetType::where('id', $id)->first();
            if ($assetType) {
                $assetType->brand = $request->brand;
                $assetType->model = $request->model;
                $assetType->configuration = $request->configuration;
                $assetType->worth = $request->worth;
                $assetType->terms_and_condition = $request->terms_and_condition;
            }
            if ($assetType->update()) {
                return ApiPayload::result('message', 'Asset Type Updated Successfully');
            } else {
                return ApiPayload::result('error', 'An Error Occurred. Please Try Again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Changes the status of the selected asset type.
     */
    public function toggleStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('asset_type_update')) {
            $asset = AssetType::find($request->id)->update(['status' => $request->status]);

            return response()->json(['success' => 'Status changed successfully.']);
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns the asset code generated for the supplied type information.
     */
    public function fetchAssetCode(Request $request)
    {
        $assetType = AssetType::where('id', $request->id)->first();
        if ($assetType) {
            $assetCode = $this->generateAssetCode($assetType);
            $availableStock = AssetStock::where('asset_code', $assetCode)->first();
            while ($availableStock) {
                $assetCode = $this->generateAssetCode($assetType);
            }
        }

        return response()->json(['assetCode' => $assetCode]);
    }

    /**
     * Builds an inventory code using the asset type and available sequence.
     */
    public function generateAssetCode($assetType)
    {
        $categoryCode = explode('-', $assetType->Category->value);
        $assetCode = strtoupper(trim($categoryCode[1])).strtoupper(substr($assetType->brand, 0, 2)).Carbon::now()->format('y').rand(0, 99).strtoupper(Str::random(2));

        return $assetCode;
    }

    /**
     * Adds incoming stock under the selected inventory type.
     */
    public function stockIn(Request $request)
    {
        if ($request->stock_count) {
            $assetType = AssetType::where('id', $request->id)->first();
            $stock = $request->stock_count;
            for ($i = 0; $i < $stock; $i++) {
                $asset = new AssetStock;
                $asset->asset_type_id = $request->id;
                $asset->serial_number = strtoupper(substr($assetType->Category->value, 0, 2)).Carbon::now()->format('dm').rand(0, 99).($i + 1);
                $asset->remarks = $request->remarks;
                $asset->is_damaged = 0;
                $asset->save();
            }

            return response()->json(['success' => 'Asset stocked in successfully.']);
        } elseif (AssetStock::where('serial_number', $request->serial_number)->first()) {
            return response()->json(['error' => 'Asset with same serial number already exists. Please check and try again.']);
        } else {
            $asset = new AssetStock;
            $asset->asset_type_id = $request->id;
            $asset->serial_number = $request->serial_number;
            $asset->asset_code = $request->asset_code;
            $asset->remarks = $request->remarks;
            $asset->is_damaged = 0;
            if ($asset->save()) {
                return response()->json(['success' => 'Asset stocked in successfully.']);
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        }
    }

    /**
     * Lists inventory stock for the selected asset type.
     */
    public function fetchStockList(Request $request)
    {
        $stockList = AssetStock::where('asset_type_id', $request->id)->get();
        $response = '';
        if ($stockList) {
            foreach ($stockList as $key => $stock) {
                $damaged = $user = $status = '';
                if ($stock->user_id == null && $stock->is_damaged == 0) {
                    $status = '<span class="badge badge-dim badge-success">Available</span>';
                } elseif ($stock->user_id) {
                    $user = 'Assigned To : '.$stock->assignedTo->name;
                } else {
                    $damaged = '<span class="badge badge-dim badge-danger mark-repaired" data-id="'.$stock->id.' ">Damaged</span>';
                }
                $assetCode = $stock->asset_code ?? 'NA';
                $remarks = $stock->remarks ?? 'NA';
                $response .= '<tr class="nk-tb-item"><td class="nk-tb-col tb-col-md update-stock-details text-primary" style="cursor:pointer;" data-id="'.$stock->id.'">'.++$key.'</td><td class="nk-tb-col tb-col-md stock-serial-number" data-id="'.$stock->serial_number.'">'.$stock->serial_number.'</td><td class="nk-tb-col tb-col-md stock-asset-code" data-id="'.$stock->asset_code.'">'.$assetCode.'</td><td class="nk-tb-col stock-remarks" data-id="'.$stock->remarks.'">'.$remarks.'</td><td class="nk-tb-col tb-col-md status" style="cursor:pointer;">'.$user.' '.$damaged.$status.'</td></tr>';
            }
        } else {
            $response = '<tr><td colspan="5" class="text-center">No Record Found</td></tr>';
        }

        return response()->json(['data' => $response]);
    }

    /**
     * Marks the selected inventory item as repaired.
     */
    public function markRepaired(Request $request)
    {
        $asset = AssetStock::where('id', $request->id)->first();
        if ($asset) {
            $asset->is_damaged = 0;
            if ($asset->update()) {
                return response()->json(['success' => 'Status updated successfully.']);
            } else {
                return response()->json(['error' => 'An error occurred. Please try again,']);
            }
        }
    }

    /**
     * Saves changes to an individual stock record.
     */
    public function updateStockDetails(Request $request)
    {
        $stock = AssetStock::where('id', $request->id)->first();
        if ($stock) {
            $stock->serial_number = $request->serial_number;
            $stock->remarks = $request->remarks;
            if ($stock->update()) {
                return response()->json(['success' => 'Record updated successfully.', 'data' => $stock]);
            } else {
                return response()->json(['error' => 'An error occurred. Please try again.']);
            }
        } else {
            return response()->json(['error' => 'An error occurred. Please try again.']);
        }
    }

    /**
     * Builds the information required to assign stock to an employee.
     */
    public function assignAsset(Request $request)
    {
        $employee = Employee::where('id', $request->employee_id)->first();
        $assetType = AssetType::where('id', $request->asset_type)->first();
        if ($employee) {
            $existingStocks = AssetStock::where('asset_type_id', $request->asset_type)->where('is_damaged', '0')->where('user_id', $employee->user_id)->whereRelation('Asset', 'recovered_on', null)->get();
            if (count($existingStocks) > 0) {
                // $unRecoveredArray = $existingStocks->where('asset.recovered_on', null)->count();
                // if ($unRecoveredArray > 0) {
                return response()->json(['error' => 'Same Asset is already assigned to employee and not yet consumed.']);
                // }
            }
            $assetStock = AssetStock::where('asset_type_id', $request->asset_type)->where('is_damaged', '0')->where('user_id', null)->first();
            if ($assetStock) {
                $asset = new Asset;
                $asset->employee_id = $request->employee_id;
                $asset->assigned_on = $request->date;
                $asset->asset_stock_id = $assetStock->id;
                if ($asset->save()) {
                    $assetStock->user_id = $employee->user_id;
                    if ($assetStock->update()) {
                        $stockData = '<a href="javascript:void(0)" class="fetch-stock-list" data-id="'.$assetType->id.'"data-type="'.ucwords($assetType->brand).ucwords($assetType->model).'">'.count($assetType->availableStock).'/'.count($assetType->damagedStock).'/'.count($assetType->totalStock).'</a>';

                        return response()->json(['success' => 'Stock assigned Successfully.', 'stock' => $stockData, 'id' => $assetType->id]);
                    } else {
                        return response()->json(['error' => 'An error occurred. Please try again.']);
                    }
                } else {
                    return response()->json(['error' => 'An error occurred. Please try again.']);
                }
            } else {
                return response()->json(['error' => 'Asset stock exhausted. Please stock-in & retry.']);
            }
        } else {
            return response()->json(['error' => 'Employee does not exist. Please check & retry.']);
        }
    }
}
