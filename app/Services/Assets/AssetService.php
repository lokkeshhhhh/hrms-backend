<?php

namespace App\Services\Assets;

use App\Models\Asset;
use App\Models\AssetRepairExpense;
use App\Models\AssetStock;
use App\Models\AssetType;
use App\Models\Dropdown;
use App\Models\Employee;
use App\Support\ApiPayload;
use App\Support\LegacyImage as Image;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AssetService
{
    /**
     * Lists assets already assigned to employees.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('asset_read')) {
            $assets = Asset::orderBy('created_at', 'desc')->get();

            return compact('assets');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads employees and asset categories for a new asset assignment.
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('asset_create')) {
            $employees = Employee::working()->orderBy('fname', 'asc')->get();
            $assetCategories = Dropdown::where('key', 'asset_type_category')->where('status', '1')->orderBy('value', 'asc')->get();

            return compact('employees', 'assetCategories');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Assigns an inventory item to an employee.
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('asset_create')) {
            $employee = Employee::where('id', $request->employee_id)->first();
            $assetStockIds = array_unique($request->asset_type_id);
            foreach ($assetStockIds as $assetStockId) {
                $assetStock = AssetStock::where('id', $assetStockId)->where('user_id', null)->where('is_damaged', 0)->first();
                if (! $assetStock) {
                    continue;
                }
                $asset = new Asset;
                $asset->employee_id = $request->employee_id;
                $asset->asset_stock_id = $assetStockId;
                $asset->assigned_on = $request->date ?? Carbon::now();
                if ($asset->save()) {
                    $assetStock->update(['user_id' => $employee->user_id]);
                }
            }

            return ApiPayload::result('message', 'Asset assigned successfully');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads an assignment with the employee, asset category, and inventory type options needed to edit it.
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('asset_update')) {
            $employees = Employee::working()->orderBy('fname', 'asc')->get();
            $asset = Asset::where('id', $id)->first();
            $selectedCategory = $asset->asset->assetType->category_id;
            $assetCategories = Dropdown::where('key', 'asset_type_category')->where('status', '1')->orderBy('value', 'asc')->get();
            $assetTypes = AssetType::where('category_id', $selectedCategory)->with('availableStock')->withCount('availableStock')->get();
            $assetTypes = collect($assetTypes)->where('available_stock_count', '>', 0);

            return compact('selectedCategory', 'asset', 'assetCategories', 'employees', 'assetTypes');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Updates the assignment and reconciles the affected inventory stock.
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('asset_update')) {
            $employee = Employee::where('id', $request->employee_id)->first();
            $asset = $oldAsset = Asset::where('id', $id)->first();
            if ($asset) {
                $asset->employee_id = $request->employee_id;
                $asset->asset_stock_id = $request->asset_stock_id;
                if ($asset->update()) {
                    $assetStock = AssetStock::where('id', $request->asset_stock_id)->first();
                    if ($oldAsset->asset_stock_id != $request->asset_stock_id) {
                        $oldAssetStock = AssetStock::where('id', $oldAsset->asset_stock_id)->first();
                        $oldAssetStock->user_id = null;
                        $oldAssetStock->update();
                        $assetStock->user_id = $employee->user_id;
                        $assetStock->update();
                    }

                    return ApiPayload::result('message', 'Assigned asset updated successfully');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Records the return of assigned equipment and updates its availability in inventory.
     */
    public function recover(Request $request)
    {
        if (auth()->user()->hasPermissionTo('asset_recover')) {
            $asset = Asset::where('id', $request->id)->first();
            $asset->is_recovered = 1;
            $asset->recovered_on = Carbon::now();
            $asset->condition = $request->condition;
            $asset->remarks = $request->remarks;
            if ($asset->update()) {
                $assetStock = AssetStock::where('id', $asset->asset_stock_id)->first();
                $assetStock->user_id = null;
                if ($request->condition == 0 || $request->condition == 1 || $request->condition == 3) {
                    $assetStock->is_damaged = 1;
                }
                if ($assetStock->update()) {
                    return response()->json(['data' => 'Asset Recovered Successfully', 'id' => $asset->id]);
                } else {
                    return response()->json(['error' => 'An error occurred. Please Try Again.']);
                }
            } else {
                return response()->json(['error' => 'An error occurred. Please Try Again.']);
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Closes a consumed assignment by recording the recovered flag and date.
     */
    public function markConsumed(Request $request)
    {
        if (auth()->user()->hasPermissionTo('asset_recover')) {
            $asset = Asset::where('id', $request->id)->first();
            $asset->is_recovered = 1;
            $asset->recovered_on = Carbon::now();
            if ($asset->update()) {
                return response()->json(['data' => 'Asset Marked Consumed Successfully', 'id' => $asset->id]);
            } else {
                return response()->json(['error' => 'An error occurred. Please Try Again.']);
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Lists the repair expenses recorded against an asset.
     */
    public function repairExpenses()
    {
        $repairExpenses = AssetRepairExpense::orderBy('created_at', 'desc')->get();

        return compact('repairExpenses');
    }

    /**
     * Loads the information needed to enter a repair expense for an asset.
     */
    public function createRepairExpense(Request $request)
    {
        $repairExpense = new AssetRepairExpense;
        $repairExpense->asset_id = $request->id;
        $repairExpense->user_id = $request->user_id;
        $repairExpense->amount = $request->amount;
        $repairExpense->employee_share_percent = $request->employee_share_percent;
        $repairExpense->employee_share_amount = $request->amount * $request->employee_share_percent / 100;
        $repairExpense->remarks = $request->remarks;
        if (! empty($request->hasFile('bill'))) {
            $filename = time();
            $imageUrl = $this->storeMedia($request->file('bill'), $filename);
            $repairExpense->bill = $imageUrl;
        }
        if ($repairExpense->save()) {
            return response()->json(['success' => 'Expense Added Successfully.']);
        } else {
            return response()->json(['error' => 'An error occurred. Please try again.']);
        }
    }

    /**
     * Loads the selected asset repair expense for editing.
     */
    public function editRepairExpenses($id)
    {
        $repairExpense = AssetRepairExpense::where('id', $id)->first();
        if ($repairExpense) {
            return compact('repairExpense');
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Saves revised repair expense details for the asset.
     */
    public function updateRepairExpenses(Request $request, $id)
    {
        $repairExpense = AssetRepairExpense::where('id', $id)->first();
        if ($repairExpense) {
            $repairExpense->amount = $request->amount;
            $repairExpense->employee_share_percent = $request->employee_share_percent;
            $repairExpense->employee_share_amount = $request->amount * $request->employee_share_percent / 100;
            $repairExpense->remarks = $request->remarks;
            if (! empty($request->hasFile('bill'))) {
                $filename = time();
                $imageUrl = $this->storeMedia($request->file('attachment'), $filename);
                $repairExpense->bill = $imageUrl;
            }
            if ($repairExpense->update()) {
                return ApiPayload::result('message', 'Assets repair expense updated successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    /**
     * Lists asset types for the selected inventory category.
     */
    public function fetchAssetType(Request $request)
    {
        $assetTypes = AssetType::where('category_id', $request->id)->where('is_consumable', '0')->with('availableStock')->withCount('availableStock')->get();
        $assetTypes = collect($assetTypes)->where('available_stock_count', '>', 0);

        return response()->json(['data' => $assetTypes]);
    }

    /**
     * Looks up assignable stock for an asset type.
     */
    public function fetchAssetStock(Request $request)
    {
        $stocks = [];
        if ($request->all == 1) {
            $stocks = AssetStock::where('asset_type_id', $request->id)->where('user_id', null)->where('is_damaged', 0)->get();
        } else {
            $stock = AssetStock::where('asset_type_id', $request->id)->where('user_id', null)->where('is_damaged', 0)->inRandomOrder()->first();
            if (! is_null($stock)) {
                array_push($stocks, $stock);
            }
        }

        return response()->json(['data' => $stocks]);
    }

    /**
     * Stores the uploaded image for an asset repair expense.
     */
    public function storeMedia($file, $filename)
    {
        if (! empty($file)) {
            $savelocation = 'storage/files/assetExpenses/';
            if (! file_exists($savelocation)) {
                mkdir($savelocation, 0755, true);
            }
            $imagename = $filename.'.'.$file->getClientOriginalExtension();
            Image::make($file->getRealPath())->save($savelocation.$imagename);

            return $imagename;
        }
    }

    /**
     * Changes the assignment status of the selected asset.
     */
    public function toggleStatus(Request $request)
    {
        $data = $request->validate(['id' => ['required', 'integer'], 'status' => ['required', 'in:0,1']]);
        $asset = Asset::findOrFail($data['id']);
        $asset->update(['status' => $data['status']]);

        return ['asset' => $asset];
    }
}
