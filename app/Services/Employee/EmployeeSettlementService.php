<?php

namespace App\Services\Employee;

use App\Enums\Employee\ExitStatus;
use App\Enums\Permission;
use App\Models\Employee;
use App\Models\EmployeeSettlement;
use App\Models\User;
use App\Services\Leaves\LeaveSettlementService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EmployeeSettlementService
{
    public function __construct(private readonly OffboardingReadinessService $readiness) {}

    /**
     * Stores earnings and deductions for a deboarded employee and calculates the net amount in minor units.
     */
    public function calculate(Employee $employee, User $actor, array $data): EmployeeSettlement
    {
        abort_unless($actor->can(Permission::EmployeeSettlementCalculate->value), 403);

        return DB::transaction(function () use ($employee, $actor, $data) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            abort_unless($employee->exit_status === ExitStatus::Deboarded && $employee->settlement?->approved_at === null,
                422, 'Deboarding is required and approved calculations are immutable.');
            $total = 0;
            foreach ($data['items'] as $item) {
                $total += $item['kind'] === 'deduction' ? -$item['amount_minor'] : $item['amount_minor'];
            }
            $settlement = $employee->settlement()->updateOrCreate([], [
                'items' => $data['items'], 'net_minor' => $total, 'currency' => strtoupper($data['currency']), 'calculated_by' => $actor->id,
            ]);
            activity('settlement')->performedOn($employee)->causedBy($actor)->event('calculated')
                ->withProperties(['settlement' => $settlement->uuid, 'net_minor' => $total])->log('Employee settlement calculated');

            return $settlement;
        });
    }

    /**
     * Checks clearance and required settlement line items before locking the approved calculation.
     */
    public function approve(Employee $employee, User $actor): EmployeeSettlement
    {
        abort_unless($actor->can(Permission::EmployeeSettlementApprove->value), 403);

        return DB::transaction(function () use ($employee, $actor) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            abort_unless($employee->exit_status === ExitStatus::Deboarded, 422);
            $this->readiness->enforce($employee, 'approve');
            $settlement = $employee->settlement;
            if ($settlement->approved_at === null) {
                $this->assertResolutionItems($employee, $settlement);
                app(EmploymentSetupService::class)->initializeLeaveQuotas($employee);
                app(LeaveSettlementService::class)->settleExit($employee, $actor->id, $settlement->items);
                $settlement->forceFill(['approved_at' => now(), 'approved_by' => $actor->id])->save();
                activity('settlement')->performedOn($employee)->causedBy($actor)->event('approved')->log('Employee settlement approved');
            }

            return $settlement;
        });
    }

    /**
     * Records an external payment or reconciled zero balance against the approved settlement amount.
     */
    public function recordPayment(Employee $employee, User $actor, array $data): EmployeeSettlement
    {
        abort_unless($actor->can(Permission::EmployeeSettlementPayment->value), 403);

        return DB::transaction(function () use ($employee, $actor, $data) {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            abort_unless($employee->exit_status === ExitStatus::Deboarded, 422);
            $this->readiness->enforce($employee, 'record_payment');
            $settlement = $employee->settlement;
            $paidAt = CarbonImmutable::parse($data['paid_at']);
            if ($settlement->paid_at !== null) {
                abort_unless($settlement->payment_reference === $data['reference'] && $settlement->paid_at->equalTo($paidAt),
                    409, 'Payment is already recorded.');

                return $settlement;
            }
            if ((int) $data['amount_minor'] !== $settlement->net_minor || $paidAt->isFuture()) {
                throw ValidationException::withMessages(['payment' => 'Record the exact approved amount and a payment time in the past.']);
            }
            $settlement->forceFill([
                'paid_at' => $paidAt, 'payment_reference' => $data['reference'], 'payment_recorded_by' => $actor->id,
            ])->save();
            activity('settlement')->performedOn($employee)->causedBy($actor)->event('payment_recorded')->log('Employee settlement payment recorded');

            return $settlement;
        });
    }

    /**
     * Requires settlement lines for asset deductions and financial dues marked for inclusion.
     */
    private function assertResolutionItems(Employee $employee, EmployeeSettlement $settlement): void
    {
        $review = $employee->offboarding_review ?? [];
        foreach (['assets' => ['deducted', 'deduction'], 'dues' => ['included', 'earning']] as $group => [$requiredResolution, $itemKind]) {
            foreach ($review[$group] ?? [] as $uuid => $entry) {
                if ($entry['resolution'] === $requiredResolution && ! collect($settlement->items)
                    ->contains(fn (array $item) => $item['kind'] === $itemKind && ($item['source'] ?? null) === $uuid && $item['amount_minor'] > 0)) {
                    throw ValidationException::withMessages(['items' => 'Add a settlement item for each approved deduction and included due.']);
                }
            }
        }
    }
}
