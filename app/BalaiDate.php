<?php

namespace App;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

class BalaiDate
{
    public function __construct(private readonly DateTimeZone $timezone) {}

    public function today(?DateTimeImmutable $instant = null): string
    {
        return ($instant ?? new DateTimeImmutable('now', $this->timezone))
            ->setTimezone($this->timezone)
            ->format('Y-m-d');
    }

    public function dayBefore(string $date): string
    {
        if (preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $date) !== 1) {
            throw new InvalidArgumentException('Expected a valid date in Y-m-d format.');
        }

        $calendarDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $this->timezone);

        if ($calendarDate === false || $calendarDate->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Expected a valid date in Y-m-d format.');
        }

        return $calendarDate->modify('-1 day')->format('Y-m-d');
    }
}
