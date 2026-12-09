<?php

namespace Tests\Unit;

use App\Services\Sla\BusinessClock;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class BusinessClockTest extends TestCase
{
    private BusinessClock $clock;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('sanad.business_hours', [
            'timezone' => 'Africa/Cairo',
            'days' => [0, 1, 2, 3, 4],
            'start' => '09:00',
            'end' => '17:00',
        ]);
        $this->clock = new BusinessClock;
    }

    public function test_it_counts_within_the_working_day(): void
    {
        $due = $this->clock->addMinutes(CarbonImmutable::parse('2026-12-07 10:00', 'Africa/Cairo'), 120);

        $this->assertSame('2026-12-07 12:00', $due->format('Y-m-d H:i'));
    }

    public function test_it_stops_at_the_end_of_the_day_and_resumes_next_morning(): void
    {
        $due = $this->clock->addMinutes(CarbonImmutable::parse('2026-12-07 16:00', 'Africa/Cairo'), 240);

        $this->assertSame('2026-12-08 12:00', $due->format('Y-m-d H:i'));
    }

    public function test_it_skips_the_friday_and_saturday_weekend(): void
    {
        $due = $this->clock->addMinutes(CarbonImmutable::parse('2026-12-10 16:30', 'Africa/Cairo'), 120);

        $this->assertSame('2026-12-13 10:30', $due->format('Y-m-d H:i'));
    }

    public function test_it_returns_the_next_opening_for_a_weekend_instant(): void
    {
        $opening = $this->clock->nextOpening(CarbonImmutable::parse('2026-12-11 12:00', 'Africa/Cairo'));

        $this->assertSame('2026-12-13 09:00', $opening->format('Y-m-d H:i'));
    }

    public function test_business_minutes_between_ignores_closed_hours(): void
    {
        $minutes = $this->clock->minutesBetween(
            CarbonImmutable::parse('2026-12-10 16:00', 'Africa/Cairo'),
            CarbonImmutable::parse('2026-12-13 10:00', 'Africa/Cairo'),
        );

        $this->assertSame(120, $minutes);
    }
}
