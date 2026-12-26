<?php

namespace App\Services;

use Carbon\CarbonInterface;

class WorkingDaysCalculator
{
    /**
     * Count whole working days (Mon–Fri) elapsed from $from to $to.
     * Example: Friday to Monday returns 1; Monday to Thursday returns 3.
     */
    public function between(CarbonInterface $from, CarbonInterface $to): int
    {
        $start = $from->copy()->startOfDay();
        $end = $to->copy()->startOfDay();

        if ($end->lte($start)) {
            return 0;
        }

        $days = 0;
        $cursor = $start->copy()->addDay();

        while ($cursor->lte($end)) {
            if ($cursor->isWeekday()) {
                $days++;
            }
            $cursor->addDay();
        }

        return $days;
    }
}
