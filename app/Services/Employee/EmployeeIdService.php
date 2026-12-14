<?php

namespace App\Services\Employee;

use App\Enums\Employee\EmploymentType;
use App\Enums\Permission;
use App\Models\Employee;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EmployeeIdService
{
    private const MAX_SEQUENCE = 999999999999;

    public const FORMATS = [
        'department_sequence' => ['department', 'sequence'],
        'department_year_sequence' => ['department', 'year', 'sequence'],
        'company_department_sequence' => ['company', 'department', 'sequence'],
        'year_sequence' => ['year', 'sequence'],
        'sequence_only' => ['sequence'],
        'office_year_sequence' => ['office', 'year', 'sequence'],
        'type_year_month_sequence' => ['employment_type', 'year', 'month', 'sequence'],
        'department_team_sequence' => ['department', 'sub_department', 'sequence'],
    ];

    public const COMPONENTS = [
        'company', 'department', 'sub_department', 'office', 'year', 'short_year',
        'month', 'employment_type', 'sequence', 'prefix', 'suffix',
    ];

    public const DEFAULTS = [
        'format' => 'department_year_sequence',
        'components' => self::FORMATS['department_year_sequence'],
        'separator' => '-',
        'start' => 1,
        'padding' => 4,
        'scope' => 'organization',
        'reset' => 'never',
        'mode' => 'automatic_with_override',
        'company' => null,
        'prefix' => null,
        'suffix' => null,
    ];

    public function __construct(private readonly EmployeePolicySettings $settings) {}

    /**
     * Loads the saved employee code format with defaults for formats saved before new settings were introduced.
     */
    public function configuration(): array
    {
        return $this->settings->get('code', self::DEFAULTS);
    }

    /**
     * Validates code components against the selected scope and reset period before saving the policy.
     */
    public function configure(array $configuration, User $actor): array
    {
        abort_unless($actor->can(Permission::EmployeePolicyManage->value), 403);
        $configuration += self::DEFAULTS;
        $components = $configuration['format'] === 'custom'
            ? $configuration['components'] : self::FORMATS[$configuration['format']];

        if (! in_array('sequence', $components, true)) {
            throw ValidationException::withMessages(['components' => 'Include the sequence component.']);
        }
        foreach (['company', 'prefix', 'suffix'] as $part) {
            if (in_array($part, $components, true) && empty($configuration[$part])) {
                throw ValidationException::withMessages([$part => 'Provide a value for the selected component.']);
            }
            $configuration[$part] = isset($configuration[$part]) ? strtoupper($configuration[$part]) : null;
        }
        $scope = $configuration['scope'];
        if ($scope !== 'organization' && ! in_array($scope, $components, true)) {
            throw ValidationException::withMessages(['scope' => 'The format must include the sequence scope component.']);
        }
        $reset = $configuration['reset'];
        if (($reset !== 'never' && ! in_array('year', $components, true))
            || ($reset === 'monthly' && ! in_array('month', $components, true))) {
            throw ValidationException::withMessages(['reset' => 'Yearly resets require the full year. Monthly resets require the full year and month.']);
        }
        if ($scope !== 'organization' && $configuration['separator'] === ''
            && count(array_intersect($components, ['department', 'sub_department', 'office', 'employment_type'])) > 1) {
            throw ValidationException::withMessages(['separator' => 'Use a separator for a scoped sequence with multiple variable organization components.']);
        }
        $configuration['components'] = $components;
        $this->settings->put('code', $configuration, $actor);

        return $configuration;
    }

    /**
     * Calculates an available employee code without advancing the sequence or registering the code as issued.
     */
    public function preview(Employee $employee, ?array $configuration = null): ?string
    {
        $configuration ??= $this->configuration();
        if ($configuration['mode'] === 'manual') {
            return null;
        }

        return $this->candidate($employee, $configuration)[0] ?? null;
    }

    /**
     * Issues an automatic or authorized manual code under a transaction lock and records the change for audit.
     */
    public function assign(Employee $employee, User $actor, ?string $manual = null, ?string $reason = null): string
    {
        abort_unless($actor->can(Permission::EmployeeCodeAssign->value), 403);
        if ($manual !== null) {
            abort_unless($actor->can(Permission::EmployeeCodeOverride->value), 403);
        }

        try {
            return DB::transaction(function () use ($employee, $actor, $manual, $reason) {
                $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
                abort_if($employee->exit_type !== null, 422, 'A separated employee cannot receive a new code.');
                if ($employee->employee_code !== null && $manual === null) {
                    return $employee->employee_code;
                }
                $this->settings->lock('code');
                $configuration = $this->configuration();

                if ($manual !== null) {
                    $code = strtoupper(trim($manual));
                    if ($code === $employee->employee_code) {
                        return $code;
                    }
                    if ($configuration['mode'] === 'automatic' || ! preg_match('~^[A-Z0-9]+(?:[-_/][A-Z0-9]+)*$~D', $code)
                        || strlen($code) > 191 || trim((string) $reason) === '') {
                        throw ValidationException::withMessages(['employee_code' => 'Manual code assignment requires an allowed code, an enabled manual mode and a reason.']);
                    }
                } else {
                    $candidate = $configuration['mode'] === 'manual' ? null : $this->candidate($employee, $configuration);
                    if ($candidate === null) {
                        throw ValidationException::withMessages(['employee_code' => 'The current format cannot generate a code for this employee. Check the required organization codes and employment details.']);
                    }
                    [$code, $scope, $number, $formatHash] = $candidate;
                    DB::table('employee_code_sequences')->upsert(
                        [['scope_key' => $scope, 'last_number' => $number, 'format_hash' => $formatHash]],
                        ['scope_key'],
                        ['last_number', 'format_hash'],
                    );
                }

                $previous = $employee->employee_code;
                $employee->update(['employee_code' => $code]);
                activity('employee-identity')->performedOn($employee)->causedBy($actor)
                    ->event($manual === null ? 'code_generated' : 'code_assigned_manually')
                    ->withProperties(['previous' => $previous, 'code' => $code, 'reason' => $reason])
                    ->log('Employee code assigned');

                return $code;
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (! str_contains($exception->getMessage(), 'issued_employee_codes_pkey')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['employee_code' => 'This employee code has already been issued.']);
        }
    }

    /**
     * Builds the code for the employee's scope and joining period and skips codes already held by the issued-code registry.
     */
    private function candidate(Employee $employee, array $configuration): ?array
    {
        $employee->loadMissing(['department', 'subDepartment', 'primaryHeadquarter']);
        $date = $employee->joining_date === null ? null : CarbonImmutable::parse($employee->joining_date);
        $values = [
            'company' => $configuration['company'],
            'department' => $employee->department?->code,
            'sub_department' => $employee->subDepartment?->code,
            'office' => $employee->primaryHeadquarter?->code,
            'year' => $date?->format('Y'),
            'short_year' => $date?->format('y'),
            'month' => $date?->format('m'),
            'employment_type' => match ($employee->employment_type) {
                EmploymentType::FTE => 'FT',
                EmploymentType::CONTRACT_EMPLOYEE => 'CT',
                EmploymentType::PROFESSIONAL => 'PR',
                EmploymentType::STIPEND => 'IN',
                default => null,
            },
            'prefix' => $configuration['prefix'],
            'suffix' => $configuration['suffix'],
        ];
        $parts = [];
        foreach ($configuration['components'] as $part) {
            $value = $part === 'sequence' ? '{sequence}' : strtoupper((string) $values[$part]);
            if ($part !== 'sequence' && ! preg_match('/^[A-Z0-9]{1,24}$/D', $value)) {
                return null;
            }
            $parts[] = $value;
        }
        if (in_array($configuration['scope'], ['department', 'office'], true)) {
            $owner = $configuration['scope'] === 'department' ? $employee->department : $employee->primaryHeadquarter;
            if (($configuration['separator'] === '' && ! ctype_alpha((string) $owner->code))
                || $owner->newQuery()->whereRaw('upper(code) = ?', [strtoupper($owner->code)])->whereKeyNot($owner->id)->exists()) {
                return null;
            }
        }
        $scope = match ($configuration['scope']) {
            'department' => 'department:'.$employee->department->uuid,
            'office' => 'office:'.$employee->primaryHeadquarter->uuid,
            'employment_type' => 'employment_type:'.$employee->employment_type->value,
            default => 'organization',
        };
        $scope .= match ($configuration['reset']) {
            'yearly' => ':'.$date->format('Y'),
            'monthly' => ':'.$date->format('Y-m'),
            default => '',
        };
        $pattern = implode($configuration['separator'], $parts);
        $hash = hash('sha256', json_encode($configuration, JSON_THROW_ON_ERROR));
        $counter = DB::table('employee_code_sequences')->where('scope_key', $scope)->first();
        $number = max((int) $configuration['start'] - 1, (int) ($counter?->last_number ?? 0));
        if ($counter?->format_hash !== $hash) {
            [$before, $after] = explode('{sequence}', $pattern, 2);
            $regex = '^'.preg_quote($before).'([0-9]{1,12})'.preg_quote($after).'$';
            $previous = DB::table('issued_employee_codes')
                ->selectRaw('max(cast(substring(normalized_code from ?) as bigint)) as latest', [$regex])
                ->value('latest');
            $number = max($number, (int) $previous);
        }

        while ($number < self::MAX_SEQUENCE) {
            $code = str_replace('{sequence}', str_pad((string) ++$number, $configuration['padding'], '0', STR_PAD_LEFT), $pattern);
            if (strlen($code) > 191) {
                break;
            }
            if (! DB::table('issued_employee_codes')->where('normalized_code', $code)->exists()) {
                return [$code, $scope, $number, $hash];
            }
        }

        return null;
    }
}
