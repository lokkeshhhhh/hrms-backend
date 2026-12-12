<?php

namespace App\Services\Employee;

use App\Enums\Employee\ReferenceStatus;
use App\Models\Employee;
use App\Support\ApiPagination;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class ReferenceService
{
    private const REFERENCE_IDS_PER_EMPLOYEE = 1_000_000;

    private const MAX_JSON_INTEGER = 9_007_199_254_740_991;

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
        $lastOrdinal = count($existing) + count($references);

        // Reserve a block of numeric IDs for each employee so verification can find the owning row.
        abort_if($lastOrdinal >= self::REFERENCE_IDS_PER_EMPLOYEE
            || $employee->id > intdiv(self::MAX_JSON_INTEGER - $lastOrdinal, self::REFERENCE_IDS_PER_EMPLOYEE),
            422,
            'The employee reference ID range is exhausted.',
        );
        $nextId = $employee->id * self::REFERENCE_IDS_PER_EMPLOYEE + count($existing) + 1;

        foreach ($references as $reference) {
            $country = $reference['country_code'] ?? null;
            $phone = $reference['phone'] ?? null;
            $timestamp = now()->toDateTimeString();
            $existing[] = [
                'id' => $nextId++,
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

    public function verify(int $id, ReferenceStatus $status): void
    {
        DB::transaction(function () use ($id, $status) {
            $employee = Employee::query()->lockForUpdate()->findOrFail(intdiv($id, self::REFERENCE_IDS_PER_EMPLOYEE));
            $references = $employee->references;
            foreach ($references as $index => $reference) {
                if ($reference['id'] !== $id || $reference['is_verified'] !== null) {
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
