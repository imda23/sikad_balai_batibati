<?php

namespace Tests\Feature;

use Tests\TestCase;

class BalaiConfigurationTest extends TestCase
{
    public function test_operational_kecamatan_is_configured_as_a_string(): void
    {
        $this->assertSame('63.01.05', config('balai.kecamatan_kode'));
    }

    public function test_operational_kecamatan_can_be_overridden_by_environment(): void
    {
        $previousValue = $_SERVER['BALAI_KECAMATAN_KODE'] ?? null;

        try {
            $_SERVER['BALAI_KECAMATAN_KODE'] = '00.00.00';

            $configuration = require config_path('balai.php');

            $this->assertSame('00.00.00', $configuration['kecamatan_kode'] ?? null);
        } finally {
            if ($previousValue === null) {
                unset($_SERVER['BALAI_KECAMATAN_KODE']);
            } else {
                $_SERVER['BALAI_KECAMATAN_KODE'] = $previousValue;
            }
        }
    }
}
