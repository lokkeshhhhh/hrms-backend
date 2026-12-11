<?php

namespace App\Actions;

use App\Models\Holiday;
use Carbon\Carbon;

class DateCalculator
{
    /**
     * Given a date, checks if it falls on a weekend or a holiday, adds day(s)
     * to it accordingly and then returns the updated date. "$date"
     * should either be an instance of Carbon or a valid date string. Returns
     * the original date itself if timed out after 60s.
     */
    public function execute(Carbon|string $date, $forWeekends = true, $forHolidays = true)
    {
        if (is_string($date)) {
            $date = Carbon::parse($date);
        }

        $originalDate = $date;
        $startTime = time();
        $timeout = 60;
        $isTimeout = false;

        while (true) {
            if (time() > $startTime + $timeout) {
                $isTimeout = true;
                break;
            }

            if ($forWeekends) {
                // Set date to monday in case of a weekend and continue.
                if ($date->isWeekend()) {
                    $date->next('Monday'); // or $date->nextWeekday();

                    continue;
                }
            }

            if ($forHolidays) {
                // Check if it's a non-discretionary holiday for the employee; break out the loop if not, otherwise add a day before continuing.
                $existingHoliday = Holiday::where('date', $date)->forEmployee()->where('is_discretionary', false)->exists();
                if (! $existingHoliday) {
                    break;
                } else {
                    $date->addDay();
                }
            }
        }

        if ($isTimeout) {
            return $originalDate;
        }

        return $date;
    }
}
