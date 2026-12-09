<?php

namespace App\Services\Sla;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Business-hours arithmetic in the desk's timezone (Cairo by default) with the
 * Egyptian working week: Sunday to Thursday, 09:00-17:00.
 *
 * SLA clocks stop outside those hours, so a ticket that arrives at 16:50 on
 * Thursday is not "late" by Sunday morning.
 */
class BusinessClock
{
    /** @var list<int> */
    private array $days;

    private string $start;

    private string $end;

    private string $timezone;

    public function __construct()
    {
        $config = config('sanad.business_hours');
        $this->days = $config['days'];
        $this->start = $config['start'];
        $this->end = $config['end'];
        $this->timezone = $config['timezone'];
    }

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone);
    }

    public function addMinutes(CarbonInterface $from, int $minutes, bool $businessHoursOnly = true): CarbonImmutable
    {
        $cursor = CarbonImmutable::instance($from)->setTimezone($this->timezone);

        if (! $businessHoursOnly) {
            return $cursor->addMinutes($minutes);
        }

        $cursor = $this->nextOpening($cursor);
        $remaining = max(0, $minutes);

        while ($remaining > 0) {
            $close = $this->closingTime($cursor);
            $available = (int) $cursor->diffInMinutes($close, false);

            if ($available <= 0) {
                $cursor = $this->nextOpening($cursor->addMinute());

                continue;
            }

            if ($remaining <= $available) {
                return $cursor->addMinutes($remaining);
            }

            $remaining -= $available;
            $cursor = $this->nextOpening($close->addMinute());
        }

        return $cursor;
    }

    /**
     * Business minutes between two instants, ignoring closed hours.
     */
    public function minutesBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        $start = CarbonImmutable::instance($from)->setTimezone($this->timezone);
        $end = CarbonImmutable::instance($to)->setTimezone($this->timezone);

        if ($end->lessThanOrEqualTo($start)) {
            return 0;
        }

        $minutes = 0;
        $cursor = $start;

        while ($cursor->lessThan($end)) {
            if (! $this->isWorkingDay($cursor)) {
                $cursor = $this->nextOpening($cursor);

                continue;
            }

            $open = $this->openingTime($cursor);
            $close = $this->closingTime($cursor);

            if ($cursor->lessThan($open)) {
                $cursor = $open;
            }

            $sliceEnd = $end->lessThan($close) ? $end : $close;
            if ($sliceEnd->greaterThan($cursor)) {
                $minutes += (int) $cursor->diffInMinutes($sliceEnd);
            }

            $cursor = $this->nextOpening($close->addMinute());
        }

        return $minutes;
    }

    public function isWorkingDay(CarbonInterface $moment): bool
    {
        return in_array((int) $moment->dayOfWeek, $this->days, true);
    }

    public function nextOpening(CarbonInterface $moment): CarbonImmutable
    {
        $cursor = CarbonImmutable::instance($moment)->setTimezone($this->timezone);
        $guard = 0;

        while ($guard++ < 14) {
            if ($this->isWorkingDay($cursor)) {
                $open = $this->openingTime($cursor);
                $close = $this->closingTime($cursor);

                if ($cursor->lessThan($open)) {
                    return $open;
                }

                if ($cursor->lessThan($close)) {
                    return $cursor;
                }
            }

            $cursor = $cursor->addDay()->startOfDay();
        }

        return $cursor;
    }

    public function openingTime(CarbonInterface $moment): CarbonImmutable
    {
        return $this->atTime($moment, $this->start);
    }

    public function closingTime(CarbonInterface $moment): CarbonImmutable
    {
        return $this->atTime($moment, $this->end);
    }

    private function atTime(CarbonInterface $moment, string $time): CarbonImmutable
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));

        return CarbonImmutable::instance($moment)->setTimezone($this->timezone)
            ->setTime($hour, $minute, 0);
    }
}
