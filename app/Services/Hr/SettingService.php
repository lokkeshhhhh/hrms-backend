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
            $settings = Setting::where('key', 'not like', 'employee.policy.%')->get();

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
        abort_if(str_starts_with((string) $request->key, 'employee.policy.'), 422, 'Use the employee policy API.');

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
        $setting = Setting::where('id', $id)->where('key', 'not like', 'employee.policy.%')->first();
        if ($setting) {
            return compact('setting');
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again,');
        }
    }

    public function update(Request $request)
    {
        abort_if(str_starts_with((string) $request->key, 'employee.policy.'), 422, 'Use the employee policy API.');

        if (auth()->user()->hasPermissionTo('setting_dashboard')) {
            $setting = Setting::where('id', $request->id)->where('key', 'not like', 'employee.policy.%')->firstOrFail();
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
