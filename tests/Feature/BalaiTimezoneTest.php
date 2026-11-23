<?php

namespace Tests\Feature;

use App\BalaiDate;
use DateTimeImmutable;
use DateTimeZone;
use Tests\TestCase;

class BalaiTimezoneTest extends TestCase
{
    public function test_application_uses_the_confirmed_balai_timezone(): void
    {
        $this->assertSame('Asia/Makassar', config('app.timezone'));
        $this->assertSame('Asia/Makassar', date_default_timezone_get());

        $dates = new BalaiDate(new DateTimeZone(config('app.timezone')));

        $this->assertSame('2026-11-12', $dates->today(new DateTimeImmutable('2026-11-11T16:00:00+00:00')));
    }
}
