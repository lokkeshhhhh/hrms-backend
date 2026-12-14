<?php

namespace App\Services\Employee;

use App\Enums\Employee\ReferenceStatus;
use App\Models\Employee;
use App\Support\ApiPagination;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ReferenceService
{
    /**
     * Pages the employee's references and attaches their identity and formatted timestamps for HR review.
     */
    public function list(Employee $employee, ApiPagination $page): LengthAwarePaginator
    {
        $identity = $employee->only(['id', 'fname', 'mname', 'lname']);

        return $page->slice($employee->references)->through(function (array $reference) use ($employee, $identity) {
            foreach (['created_at', 'updated_at'] as $field) {
                $reference[$field] = isset($reference[$field]) ? Carbon::parse($reference[$field])->toJSON() : null;
            }

            return $reference + [
                'employee_id' => $employee->id,
                'employee' => $identity + ['full_name' => $employee->full_name],
            ];
        });
    }

    /**
     * Adds one HR-supplied reference while holding the employee lock to preserve concurrent changes.
     */
    public function add(Employee $employee, array $reference): void
    {
        DB::transaction(function () use ($employee, $reference) {
            $locked = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $this->append($locked, [$reference]);
        });
    }

    /** The caller holds the employee row lock so a concurrent submission cannot overwrite the array. */
    public function append(Employee $employee, array $references): void
    {
        $existing = $employee->references;
        foreach ($references as $reference) {
            $country = $reference['country_code'] ?? null;
            $phone = $reference['phone'] ?? null;
            $timestamp = now()->toDateTimeString();
            $existing[] = [
                'id' => (string) Str::uuid(),
                'name' => $reference['name'],
                'phone' => $phone && $country ? $country.'-'.$phone : $phone,
                'email' => $reference['email'],
                'designation' => $reference['designation'],
                'organization' => $reference['organization'],
                'is_verified' => null,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }
        $employee->references = $existing;
        $employee->save();
    }

    /**
     * Finds a reference by UUID and records the first verification decision under the employee lock.
     */
    public function verify(string $id, ReferenceStatus $status): void
    {
        DB::transaction(function () use ($id, $status) {
            $employee = Employee::whereJsonContains('references', [['id' => strtolower($id)]])->lockForUpdate()->firstOrFail();
            $references = $employee->references;
            foreach ($references as $index => $reference) {
                if ($reference['id'] !== strtolower($id) || $reference['is_verified'] !== null) {
                    continue;
                }
                $reference['is_verified'] = $status->value;
                $reference['updated_at'] = now()->toDateTimeString();
                $references[$index] = $reference;
                $employee->references = $references;
                $employee->save();

                return;
            }
            abort(404, 'Reference does not exist, please check.');
        });
    }
}
