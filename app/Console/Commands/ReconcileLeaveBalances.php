<?php

namespace App\Console\Commands;

use App\Models\LeaveQuota;
use App\Services\Leaves\LeaveLedger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class ReconcileLeaveBalances extends Command
{
    protected $signature = 'leaves:reconcile';

    protected $description = 'Compare quota summaries with their immutable ledger';

    public function handle(LeaveLedger $ledger): int
    {
        $failed = false;
        LeaveQuota::eachById(function (LeaveQuota $quota) use ($ledger, &$failed) {
            $differences = DB::transaction(fn () => $ledger->reconcile(LeaveQuota::lockForUpdate()->findOrFail($quota->id)));
            if ($differences) {
                $this->error($quota->uuid.' '.json_encode($differences));
                $failed = true;
            }
        });

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
