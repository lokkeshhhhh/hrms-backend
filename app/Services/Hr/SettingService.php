<?php

namespace App\Services\Hr;

use App\Models\Setting;
use App\Support\ApiPayload;
use Illuminate\Http\Request;

class SettingService
{
    /**
     * Lists the general application settings available through HR administration.
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('setting_dashboard')) {
            $settings = Setting::where('key', 'not like', 'employee.policy.%')->get();

            return compact('settings');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access,');
        }
    }

    /**
     * Returns the new application setting form payload, which has no server-provided options.
     */
    public function create()
    {
        return [];
    }

    /**
     * Creates a general application setting and rejects keys reserved for employee policies.
     */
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

    /**
     * Loads a general application setting for editing after confirming it is outside the employee policy namespace.
     */
    public function edit($id)
    {
        $setting = Setting::where('id', $id)->where('key', 'not like', 'employee.policy.%')->first();
        if ($setting) {
            return compact('setting');
        } else {
            return ApiPayload::result('error', 'An error occurred. Please try again,');
        }
    }

    /**
     * Updates the key and value of a general application setting and enforces the employee policy namespace.
     */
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
