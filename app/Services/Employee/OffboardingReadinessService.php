<?php

namespace App\Services\Employee;

use App\Enums\Employee\ExitStatus;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class OffboardingReadinessService
{
    public const DEFAULTS = [
        'required_clearance_departments' => [],
        'require_separation_approval' => false,
    ];

    public function __construct(private readonly EmployeePolicySettings $settings) {}

    /**
     * Loads the separation approval and departmental clearance policy.
     */
    public function policy(): array
    {
        return $this->settings->get('offboarding', self::DEFAULTS);
    }

    /**
     * Reports unresolved department clearances, assets, dues, and settlement milestones for the employee's exit.
     */
    public function evaluate(Employee $employee): array
    {
        $policy = $this->policy();
        $review = $employee->offboarding_review ?? [];
        $settlement = $employee->settlement;
        $assets = Schema::hasTable('assets') ? $employee->assignedAssets()->pluck('uuid')->all() : [];
        $dues = Schema::hasTable('salaries') ? $employee->salaries()
            ->where('status', 2)->where('is_fully_paid', 0)->pluck('uuid')->all() : [];
        $unresolvedAssets = array_values(array_diff($assets, array_keys($review['assets'] ?? [])));
        $unresolvedDues = array_values(array_diff($dues, array_keys($review['dues'] ?? [])));
        $clearances = array_values(array_diff($policy['required_clearance_departments'], array_keys($review['departments'] ?? [])));
        $requirements = [
            'separation_recorded' => $employee->exit_type !== null && $employee->last_working_date !== null,
            'separation_approved' => ! $policy['require_separation_approval'] || isset($review['separation_approval']),
            'last_working_date_reached' => $employee->last_working_date !== null && $employee->last_working_date <= today()->toDateString(),
            'departmental_clearance' => $clearances === [],
            'asset_clearance' => $unresolvedAssets === [],
            'deboarding_completed' => $employee->exit_status !== ExitStatus::Pending && $employee->deboarding_date !== null,
            'financial_dues_reviewed' => $unresolvedDues === [],
            'settlement_calculated' => $settlement !== null,
            'settlement_approved' => $settlement?->approved_at !== null,
            'payment_recorded' => $settlement?->paid_at !== null,
        ];
        $blocking = array_keys(array_filter($requirements, fn (bool $value) => ! $value));

        return [
            'requirements' => $requirements, 'blocking' => $blocking, 'ready' => $blocking === [],
            'pending_departments' => $clearances, 'outstanding_assets' => $unresolvedAssets,
            'outstanding_financial_dues' => $unresolvedDues,
            'resolutions' => [
                'assets' => $review['assets'] ?? [],
                'dues' => $review['dues'] ?? [],
                'departments' => $review['departments'] ?? [],
            ],
        ];
    }

    /**
     * Blocks a specific exit action on the requirements due at that stage of offboarding.
     */
    public function enforce(Employee $employee, string $step): void
    {
        $this->settings->lock('offboarding');
        $unmet = $this->evaluate($employee)['blocking'];
        $after = match ($step) {
            'deboard' => ['deboarding_completed', 'financial_dues_reviewed', 'settlement_calculated', 'settlement_approved', 'payment_recorded'],
            'approve' => ['settlement_approved', 'payment_recorded'],
            'record_payment' => ['payment_recorded'],
            default => [],
        };
        if (($blocking = array_values(array_diff($unmet, $after))) !== []) {
            throw ValidationException::withMessages(['offboarding' => $blocking]);
        }
    }

    /**
     * Records and audits a separation approval or a resolution for a department, asset, or financial due.
     */
    public function review(Employee $employee, User $actor, array $data): void
    {
        DB::transaction(function () use ($employee, $actor, $data) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $this->settings->lock('offboarding');
            abort_unless($employee->exit_type !== null && $employee->exit_status !== ExitStatus::Settled
                && $employee->settlement?->approved_at === null, 422, 'The separation is unavailable for clearance changes.');

            $review = $employee->offboarding_review ?? [];
            $entry = ['resolution' => $data['resolution'], 'reason' => $data['reason'], 'at' => now()->toISOString()];
            $id = $data['item'] ?? null;
            switch ($data['kind']) {
                case 'separation':
                    abort_unless($data['resolution'] === 'approved' && $employee->exit_status === ExitStatus::Pending, 422);
                    $review['separation_approval'] = $entry;
                    break;
                case 'departments':
                    abort_unless($data['resolution'] === 'cleared' && in_array($id, $this->policy()['required_clearance_departments'], true), 422);
                    $review['departments'][$id] = $entry;
                    break;
                case 'assets':
                    abort_unless(in_array($data['resolution'], ['deducted', 'waived', 'alternative'], true)
                        && Schema::hasTable('assets') && $employee->assignedAssets()->where('uuid', $id)->exists(), 422);
                    $review['assets'][$id] = $entry;
                    break;
                case 'dues':
                    abort_unless(in_array($data['resolution'], ['included', 'waived', 'paid_separately'], true)
                        && Schema::hasTable('salaries') && $employee->salaries()->where('status', 2)->where('uuid', $id)->exists(), 422);
                    $review['dues'][$id] = $entry;
                    break;
            }
            $employee->forceFill(['offboarding_review' => $review])->save();
            if ($data['kind'] === 'dues' && $this->evaluate($employee)['requirements']['financial_dues_reviewed']) {
                DB::selectOne('SELECT hrms_workflow_event(?, ?, ?)', [
                    $employee->id, 'dues_clearance_completed', 'dues-cleared:'.$employee->id,
                ]);
            }
            activity('offboarding')->performedOn($employee)->causedBy($actor)->event('clearance_recorded')
                ->withProperties($data)->log('Offboarding review recorded');
        });
    }
}
