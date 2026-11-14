<?php

namespace Tests\Unit;

use App\AuditRedactor;
use PHPUnit\Framework\TestCase;

class AuditRedactorValueTest extends TestCase
{
    public function test_trimmed_zero_stays_filled_and_false_stays_false(): void
    {
        $safe = (new AuditRedactor)->snapshots(
            ['no_hp' => null, 'alamat' => null, 'status_aktif' => false],
            ['no_hp' => ' 0 ', 'alamat' => ' 0 ', 'status_aktif' => false],
            null,
        );

        $this->assertSame('*', $safe['after']['no_hp']['nilai']);
        $this->assertSame('[alamat disamarkan]', $safe['after']['alamat']['nilai']);
        $this->assertTrue($safe['after']['no_hp']['berubah']);
        $this->assertTrue($safe['after']['alamat']['berubah']);
        $this->assertFalse($safe['after']['status_aktif']);
    }
}
