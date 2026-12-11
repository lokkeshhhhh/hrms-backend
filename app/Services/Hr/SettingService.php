<?php

namespace App\Services\Hr;

use App\Models\Setting;
use App\Support\ApiPayload;
use Illuminate\Http\Request;

class SettingService
{
    public function index()
    {
        if (auth()->user()->hasPermissionTo('setting_dashboard')) {
            $settings = Setting::all();

            return compact('settings');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access,');
        }
    }

    public function create()
    {
        return [];
    }

    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('setting_dashboard')) {
            $setting = new Setting;
            $setting->key = $request->key;
            $setting->value = $request->value;
            if ($setting->save()) {
                return ApiPayload::result('message', 'Setting saved successfully');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again,');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access,');
        }
    }

    public function edit($id)
    {
        $setting = Setting::where('id', $id)->first();
        if ($setting) {
            return compact('setting');
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again,');
        }
    }

    public function update(Request $request)
    {
        if (auth()->user()->hasPermissionTo('setting_dashboard')) {
            $setting = Setting::where('id', $request->id)->first();
            if ($setting) {
                $setting->key = $request->key;
                $setting->value = $request->value;
                if ($setting->update()) {
                    return ApiPayload::result('message', 'Setting updated successfully');
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again,');
                }
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again,');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access,');
        }
    }
}
