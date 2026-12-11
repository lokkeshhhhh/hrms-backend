<?php

namespace App\Services\Hr;

use App\Models\Dropdown;
use App\Support\ApiPayload;
use Illuminate\Http\Request;

class DropdownService
{
    public function index()
    {
        $dropdowns = Dropdown::orderBy('key', 'asc')->get();

        return compact('dropdowns');
    }

    public function create()
    {
        $distinctKeys = Dropdown::where('status', '1')->select('key')->distinct()->get();
        $allValues = Dropdown::where('status', '1')->get();

        return compact('distinctKeys', 'allValues');
    }

    public function store(Request $request)
    {
        $allValues = explode(',', $request->value);
        if ($allValues) {
            foreach ($allValues as $item) {
                $option = Dropdown::where('value', $item)->where('key', $request->key)->first();
                if (! $option) {
                    $dropdown = new Dropdown;
                    $dropdown->key = $request->key;
                    $dropdown->key_sub = $request->key_sub;
                    $dropdown->value = $item;
                    $dropdown->save();
                }
            }
            if ($dropdown->save()) {
                return ApiPayload::result('message', 'Dropdown option added successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    public function edit($id)
    {
        $option = Dropdown::where('id', $id)->first();
        $distinctKeys = Dropdown::where('status', '1')->select('key')->distinct()->get();
        $allValues = Dropdown::where('status', '1')->get();

        return compact('distinctKeys', 'allValues', 'option');
    }

    public function update(Request $request, $id)
    {
        $dropdown = Dropdown::where('id', $id)->first();
        if ($dropdown) {
            $dropdown->key = $request->key;
            $dropdown->key_sub = $request->key_sub;
            $dropdown->value = $request->value;
            if ($dropdown->save()) {
                return ApiPayload::result('message', 'Dropdown option added successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    public function destroy($id)
    {
        $dropdown = Dropdown::where('id', $id)->first();
        if ($dropdown->delete()) {
            return ApiPayload::result('message', 'Dropdown option deleted successfully');
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again.');
        }
    }

    public function toggleStatus(Request $request)
    {
        $dropdown = Dropdown::find($request->id)->update(['status' => $request->status]);

        return response()->json(['success' => 'Status changed successfully.']);
    }
}
