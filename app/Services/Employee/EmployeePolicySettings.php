<?php

namespace App\Services\Employee;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class EmployeePolicySettings
{
    /**
     * Loads a namespaced employee policy and fills settings missing from the stored policy with defaults.
     */
    public function get(string $policy, array $defaults): array
    {
        $value = Setting::where('key', 'employee.policy.'.$policy)->value('value');

        return $value === null ? $defaults : json_decode($value, true, flags: JSON_THROW_ON_ERROR) + $defaults;
    }

    /**
     * Saves a policy under a PostgreSQL transaction lock and logs the previous and updated values.
     */
    public function put(string $policy, array $value, User $actor): void
    {
        DB::transaction(function () use ($policy, $value, $actor) {
            $this->lock($policy);
            $setting = Setting::firstOrNew(['key' => 'employee.policy.'.$policy]);
            $previous = $setting->exists ? json_decode($setting->value, true, flags: JSON_THROW_ON_ERROR) : null;
            $setting->value = json_encode($value, JSON_THROW_ON_ERROR);
            $setting->save();

            activity('employee-policy')->causedBy($actor)
                ->event('updated')->withProperties(['policy' => $policy, 'previous' => $previous, 'current' => $value])
                ->log('Employee policy updated');
        });
    }

    /**
     * Serializes policy changes with employee operations that depend on the same rules.
     */
    public function lock(string $policy): void
    {
        DB::selectOne('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['employee.policy.'.$policy]);
    }
}
