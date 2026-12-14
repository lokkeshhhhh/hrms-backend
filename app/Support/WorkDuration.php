<?php

namespace App\Support;

use Carbon\CarbonImmutable;

final class WorkDuration
{
    /**
     * Converts two work timestamps to a duration in seconds when both are present.
     */
    public static function seconds(?string $start, ?string $end): ?int
    {
        if ($start === null || $end === null) {
            return null;
        }

        return (int) CarbonImmutable::parse($start)->diffInSeconds(CarbonImmutable::parse($end), true);
    }

    /**
     * Totals work durations by review status for attendance and timelog reporting.
     */
    public static function byStatus(iterable $timelogs): array
    {
        $totals = ['approved' => 0, 'pending' => 0, 'rejected' => 0, 'resubmit' => 0, 'total' => 0];
        $statuses = [0 => 'rejected', 1 => 'approved', 2 => 'pending', 3 => 'resubmit'];

        foreach ($timelogs as $timelog) {
            $duration = self::seconds($timelog->start_time, $timelog->end_time) ?? 0;
            $status = $statuses[$timelog->status] ?? null;
            if ($status !== null) {
                $totals[$status] += $duration;
            }
            $totals['total'] += $duration;
        }

        return $totals;
    }
}
