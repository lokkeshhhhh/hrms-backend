<?php

namespace App\Console\Commands;

use App\Models\LeaveYear;
use App\Services\Leaves\LeavePolicyService;
use App\Services\Leaves\LeaveSettlementService;
use Illuminate\Console\Command;

final class ProcessLeaveCycles extends Command
{
    protected $signature = 'leaves:close-cycles';

    protected $description = 'Close ended leave cycles and create their successor cycles';

    public function handle(LeaveSettlementService $settlement, LeavePolicyService $policies): int
    {
        LeaveYear::whereNull('closed_at')->where('ends_on', '<', today()->toDateString())
            ->lazyById()->each(function (LeaveYear $year) use ($settlement, $policies) {
                $requiresDecision = $policies->released($year->ends_on)->where('calendar', $year->calendar)
                    ->where('start_month', $year->start_month)->where('start_day', $year->start_day)
                    ->whereRelation('rules', 'allow_encashment', true)->exists();
                if (! $requiresDecision) {
                    $settlement->execute($year);
                }
            });

        return self::SUCCESS;
    }
}
