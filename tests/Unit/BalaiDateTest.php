<?php

namespace Tests\Unit;

use App\BalaiDate;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BalaiDateTest extends TestCase
{
    #[DataProvider('midnightCases')]
    public function test_today_follows_the_balai_timezone(string $instant, string $expected): void
    {
        $dates = new BalaiDate(new DateTimeZone('Asia/Makassar'));

        $this->assertSame($expected, $dates->today(new DateTimeImmutable($instant)));
    }

    /** @return array<string, array{string, string}> */
    public static function midnightCases(): array
    {
        return [
            'before midnight' => ['2026-11-11T15:59:59+00:00', '2026-11-11'],
            'at midnight' => ['2026-11-11T16:00:00+00:00', '2026-11-12'],
            'new year' => ['2026-12-31T16:00:00+00:00', '2027-01-01'],
        ];
    }

    #[DataProvider('previousDayCases')]
    public function test_day_before_uses_the_given_calendar_date(string $date, string $expected): void
    {
        $dates = new BalaiDate(new DateTimeZone('Asia/Makassar'));

        $this->assertSame($expected, $dates->dayBefore($date));
    }

    /** @return array<string, array{string, string}> */
    public static function previousDayCases(): array
    {
        return [
            'historical date' => ['2025-06-15', '2025-06-14'],
            'year boundary' => ['2027-01-01', '2026-12-31'],
            'leap year' => ['2024-03-01', '2024-02-29'],
        ];
    }

    #[DataProvider('invalidDates')]
    public function test_day_before_rejects_invalid_date_only_values(string $date): void
    {
        $dates = new BalaiDate(new DateTimeZone('Asia/Makassar'));

        $this->expectException(InvalidArgumentException::class);

        $dates->dayBefore($date);
    }

    /** @return list<array{string}> */
    public static function invalidDates(): array
    {
        return [
            ['2026-02-30'],
            ['2026-1-01'],
            ['2026-11-12T00:00:00+08:00'],
        ];
    }
}
