<?php

namespace App\Services\Leaves;

use App\Enums\Leaves\LeaveLedgerType as Type;
use App\Models\Leave;
use App\Models\LeaveLog;
use App\Models\LeavePolicyRule;
use App\Models\LeaveQuota;
use App\Models\LeaveYear;
use App\Support\ApiPayload;
use Illuminate\Support\Facades\DB;

final class LeaveLedger
{
    public static function units(string|int|null $quantity): int
    {
        $quantity = (string) ($quantity ?? '0');
        $negative = str_starts_with($quantity, '-');
        [$whole, $fraction] = array_pad(explode('.', ltrim($quantity, '+-'), 2), 2, '');
        $units = (int) $whole * 100 + (int) str_pad(substr($fraction, 0, 2), 2, '0');

        return $negative ? -$units : $units;
    }

    public static function decimal(int $units): string
    {
        $absolute = abs($units);

        return sprintf('%s%d.%02d', $units < 0 ? '-' : '', intdiv($absolute, 100), $absolute % 100);
    }

    public function quota(int $employee, int $type, LeaveYear $year): LeaveQuota
    {
        return LeaveQuota::firstOrCreate([
            'employee_id' => $employee, 'leave_type_id' => $type, 'leave_year_id' => $year->id,
        ]);
    }

    public function available(LeaveQuota $quota): int
    {
        return self::units($quota->opening) + self::units($quota->accrued)
            + self::units($quota->carried_forward) + self::units($quota->adjustment)
            - self::units($quota->reserved) - self::units($quota->used)
            - self::units($quota->expired) - self::units($quota->encashed);
    }

    public function assertBalance(LeavePolicyRule $rule, int $available, int $requested): void
    {
        $limit = $rule->allow_negative_balance ? self::units($rule->negative_balance_limit) : 0;
        if ($available - $requested < -$limit) {
            ApiPayload::invalid(['balance' => 'Insufficient available leave for this cycle.']);
        }
    }

    public function post(
        LeaveQuota $quota, Type $type, int $units, string $key, string $effectiveOn,
        ?int $actor = null, ?Leave $leave = null, ?int $run = null, ?string $reason = null, ?int $reversalOf = null,
    ): ?LeaveLog {
        if ($units === 0) {
            return null;
        }

        return DB::transaction(function () use ($quota, $type, $units, $key, $effectiveOn, $actor, $leave, $run, $reason, $reversalOf) {
            $locked = LeaveQuota::lockForUpdate()->findOrFail($quota->id);
            $quota->setRawAttributes($locked->getAttributes(), true);
            if ($entry = LeaveLog::where('idempotency_key', $key)->first()) {
                abort_unless($entry->leave_quota_id === $quota->id && $entry->transaction_type === $type
                    && self::units($entry->quantity) === $units, 409, 'This transaction key was already used.');

                return $entry;
            }

            $reversal = match ($type) {
                Type::ReservationRelease => Type::Reservation,
                Type::Refund => Type::Consumption,
                default => null,
            };
            $reversalId = $reversalOf ?? ($leave && $reversal ? $quota->transactions()->where('leave_id', $leave->id)
                ->where('transaction_type', $reversal->value)->latest('id')->value('id') : null);
            foreach ($this->deltas($type, $units) as $component => $delta) {
                $quota->{$component} = self::decimal(self::units($quota->{$component}) + $delta);
            }
            $quota->save();

            return $quota->transactions()->create([
                'transaction_type' => $type, 'quantity' => self::decimal($units), 'idempotency_key' => $key,
                'effective_on' => $effectiveOn, 'assigner_id' => $actor, 'leave_id' => $leave?->id,
                'leave_cycle_run_id' => $run, 'remarks' => $reason, 'reversal_of_id' => $reversalId,
                'resulting_balance' => self::decimal($this->available($quota)),
            ]);
        });
    }

    public function leave(Leave $leave, Type $type, ?int $actor = null): void
    {
        if (! $leave->leavePolicyRule->requires_quota) {
            return;
        }
        $year = LeaveYear::sharedLock()->findOrFail($leave->leave_year_id);
        $quota = $this->quota($leave->employee_id, $leave->leave_type_id, $year);
        $quantity = self::units($leave->quantity);
        if ($type === Type::Reservation) {
            abort_if($year->closed_at || $quota->settled_at, 422, 'Leave cannot be reserved against a closed balance.');
            $this->assertBalance($leave->leavePolicyRule, $this->available($quota), $quantity);
        }
        $key = "leave:{$leave->id}:{$leave->revision}:{$type->value}";
        $this->post($quota, $type, $quantity, $key, $leave->date, $actor, $leave);
        if (($year->closed_at || $quota->settled_at) && in_array($type, [Type::Refund, Type::ReservationRelease], true)) {
            $this->post($quota, Type::AnnualExpiry, $quantity, $key.':closed', $leave->date, $actor, $leave,
                reason: 'Post-close release of previously committed entitlement.');
        }
    }

    public function reconcile(LeaveQuota $quota): array
    {
        $expected = [];
        $quota->transactions()->selectRaw('transaction_type, sum(quantity) as total')->groupBy('transaction_type')->get()
            ->each(function (LeaveLog $entry) use (&$expected) {
                foreach ($this->deltas($entry->transaction_type, self::units($entry->total)) as $component => $delta) {
                    $expected[$component] = ($expected[$component] ?? 0) + $delta;
                }
            });

        $differences = [];
        foreach (['opening', 'accrued', 'carried_forward', 'adjustment', 'reserved', 'used', 'expired', 'encashed'] as $component) {
            if (self::units($quota->{$component}) !== ($expected[$component] ?? 0)) {
                $differences[$component] = self::decimal($expected[$component] ?? 0);
            }
        }

        return $differences;
    }

    private function deltas(Type $type, int $units): array
    {
        return match ($type) {
            Type::Opening => ['opening' => $units],
            Type::Allocation, Type::Proration => ['accrued' => $units],
            Type::Reservation => ['reserved' => $units],
            Type::Consumption => ['reserved' => -$units, 'used' => $units],
            Type::ReservationRelease => ['reserved' => -$units],
            Type::Refund => ['used' => -$units],
            Type::CarryForward => ['carried_forward' => $units],
            Type::AnnualExpiry => ['expired' => $units],
            Type::Encashment => ['encashed' => $units],
            Type::Adjustment, Type::DeficitSettlement, Type::SettlementTransfer => ['adjustment' => $units],
        };
    }
}
