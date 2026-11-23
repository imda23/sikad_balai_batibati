<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordHashConfigurationTest extends TestCase
{
    public function test_new_passwords_use_available_argon2id(): void
    {
        $this->assertTrue(in_array('argon2id', password_algos(), true));
        $hash = Hash::make(Str::random(40));

        $this->assertSame('argon2id', Hash::info($hash)['algoName']);
    }

    public function test_full_passphrase_is_checked_beyond_seventy_two_bytes(): void
    {
        $prefix = Str::random(72);
        $password = $prefix.Str::random(24);
        $hash = Hash::make($password);

        $this->assertTrue(Hash::check($password, $hash));
        $this->assertFalse(Hash::check($prefix.Str::random(24), $hash));
    }

    public function test_legacy_bcrypt_hashes_can_still_be_verified(): void
    {
        $password = Str::random(40);
        $legacy = Hash::driver('bcrypt')->make($password);

        $this->assertTrue(Hash::check($password, $legacy));
        $this->assertFalse(Hash::check(Str::random(40), $legacy));
    }
}
