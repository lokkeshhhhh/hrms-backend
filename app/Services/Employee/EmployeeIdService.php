<?php

namespace App\Services\Employee;

use App\Enums\Employee\EmploymentType;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EmployeeIdService
{
    public function preview(Employee $employee): ?string
    {
        $departmentCode = $employee->department?->code;
        if (! $departmentCode) {
            return null;
        }

        $contract = $employee->employment_type === EmploymentType::CONTRACT_EMPLOYEE;
        $year = now()->format('y');
        $latest = $this->latest($departmentCode, $year, $contract);
        $number = $latest ? (ord($latest[0]) - ord('A')) * 99 + (int) substr($latest, 1) : 0;
        if ($number >= 26 * 99) {
            return null;
        }

        return sprintf('%s%s%02d%s%s', $departmentCode, chr(ord('A') + intdiv($number, 99)), $number % 99 + 1, $year, $contract ? 'C' : '');
    }

    /** Serialize ID checks and writes across onboarding paths within their database transactions. */
    public function lock(): void
    {
        DB::select("SELECT pg_advisory_xact_lock(hashtext('hrms.employee_id'))");
    }

    public function assertNext(Employee $employee, string $id, EmploymentType $employmentType): void
    {
        $prefix = $employee->department?->code;
        $contract = $employmentType === EmploymentType::CONTRACT_EMPLOYEE;
        $suffix = $contract ? 'C' : '';
        $pattern = '/^'.preg_quote((string) $prefix, '/').'([A-Z](?:0[1-9]|[1-9][0-9]))([0-9]{2})'.$suffix.'$/D';
        if (! $prefix || ! preg_match($pattern, $id, $parts)) {
            throw ValidationException::withMessages(['employee_code' => 'Use the employee code format for the selected department and employment type.']);
        }

        $latest = $this->latest($prefix, $parts[2], $contract);
        if ($latest !== null && strcmp($parts[1], $latest) <= 0) {
            throw ValidationException::withMessages(['employee_code' => 'Employee ID is already in use or is earlier than the latest ID in this sequence.']);
        }
    }

    private function latest(string $prefix, string $year, bool $contract): ?string
    {
        $suffix = $contract ? 'C' : '';
        $prefixLength = mb_strlen($prefix);

        // Department changes and archived employees do not release issued IDs.
        return Employee::withTrashed()
            ->whereRaw('left(employee_code, ?) = ?', [$prefixLength, $prefix])
            ->whereRaw('substring(employee_code from cast(? as integer)) ~ ?', [$prefixLength + 1, '^[A-Z](0[1-9]|[1-9][0-9])'.$year.$suffix.'$'])
            ->selectRaw('substring(employee_code from ? for 3) AS sequence', [$prefixLength + 1])
            ->orderByDesc('sequence')
            ->value('sequence');
    }
}
