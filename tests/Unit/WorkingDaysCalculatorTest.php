<?php

namespace Tests\Unit;

use App\Services\WorkingDaysCalculator;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class WorkingDaysCalculatorTest extends TestCase
{
    public function test_same_day_returns_zero(): void
    {
        $calc = new WorkingDaysCalculator;
        $monday = Carbon::parse('2026-12-21 09:00:00');

        $this->assertSame(0, $calc->between($monday, $monday->copy()->addHours(5)));
    }

    public function test_friday_to_monday_counts_one_working_day(): void
    {
        $calc = new WorkingDaysCalculator;
        $friday = Carbon::parse('2026-12-18 10:00:00');
        $monday = Carbon::parse('2026-12-21 10:00:00');

        $this->assertSame(1, $calc->between($friday, $monday));
    }

    public function test_excludes_weekends_across_two_weeks(): void
    {
        $calc = new WorkingDaysCalculator;
        $start = Carbon::parse('2026-12-14 08:00:00'); // Monday
        $end = Carbon::parse('2026-12-23 17:00:00');   // Next Wednesday

        $this->assertSame(7, $calc->between($start, $end));
    }
}
