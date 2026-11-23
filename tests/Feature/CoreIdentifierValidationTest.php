<?php

namespace Tests\Feature;

use App\CoreIdentifierValidator;
use App\Models\DesaKelurahan;
use App\Models\Kader;
use App\Models\KelompokKegiatan;
use App\Models\Plkb;
use App\Models\Rt;
use App\Models\User;
use App\Username;
use Closure;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CoreIdentifierValidationTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
    }

    #[DataProvider('validUsernames')]
    public function test_username_helper_and_validator_use_one_canonical_identity(string $input, string $expected): void
    {
        $this->assertSame($expected, Username::normalize($input));
        $validated = CoreIdentifierValidator::user(['username' => $input, 'role' => 'admin']);
        $this->assertSame($expected, $validated['username']);
    }

    /** @return array<string, array{string, string}> */
    public static function validUsernames(): array
    {
        return [
            'capital and edge whitespace' => [" \tKaderAni\r\n", 'kaderani'],
            'unicode edge whitespace' => ["\u{00A0}KaderAni\u{2003}", 'kaderani'],
            'minimum and punctuation' => ['._-', '._-'],
            'maximum after trimming' => [' '.str_repeat('A', 30).' ', str_repeat('a', 30)],
        ];
    }

    #[DataProvider('invalidUsernames')]
    public function test_backend_rejects_invalid_username_without_repairing_it(mixed $input): void
    {
        $this->assertValidationRejects(fn () => CoreIdentifierValidator::user(['username' => $input, 'role' => 'admin']), 'username');
    }

    #[DataProvider('invalidUsernames')]
    public function test_model_rejects_invalid_username_before_sql(mixed $input): void
    {
        $this->assertValidationRejects(fn () => User::factory()->make(['username' => $input]), 'username');
    }

    /** @return array<string, array{mixed}> */
    public static function invalidUsernames(): array
    {
        return [
            'two' => ['ab'], 'thirty one' => [str_repeat('a', 31)],
            'blank' => [" \t\n"], 'middle whitespace' => ['kader ani'],
            'accent' => ["kad\u{00E9}r"], 'emoji' => ["kader\u{1F600}"],
            'at' => ['kader@ani'], 'nul at edge' => ["kader\0"],
            'trailing newline after invalid punctuation' => ["kader@\n"],
            'integer' => [123], 'array' => [['kader']], 'null' => [null],
        ];
    }

    public function test_model_normalizes_username_and_preserves_password_hash(): void
    {
        $password = ' Synthetic Password With Spaces 123! ';
        $user = User::factory()->create(['username' => ' Synthetic.User ', 'password' => $password]);
        $hash = $user->fresh()->password;

        $user->updateQuietly(['username' => "\tSYNTHETIC.NEW\n"]);

        $this->assertSame('synthetic.new', $user->fresh()->username);
        $this->assertSame($hash, $user->fresh()->password);
        $this->assertTrue(Hash::check($password, $hash));
        $this->assertFalse(Hash::check(trim($password), $hash));
    }

    public function test_username_unique_uses_normalized_value_and_update_ignores_only_the_current_model(): void
    {
        $first = User::factory()->create(['username' => 'synthetic.first']);
        $second = User::factory()->create(['username' => 'synthetic.second']);

        $this->assertSame('synthetic.first', CoreIdentifierValidator::user(['username' => ' SYNTHETIC.FIRST '], $first)['username']);
        $this->assertValidationRejects(fn () => CoreIdentifierValidator::user(['username' => ' SYNTHETIC.FIRST '], $second), 'username');
        $this->assertSame('synthetic.second', $second->fresh()->username);
        $this->assertDatabaseCount('users', 2);
    }

    #[DataProvider('invalidRoles')]
    public function test_backend_rejects_invalid_role_identity_pair(string $role, ?int $kaderId, string $field): void
    {
        $this->assertValidationRejects(fn () => CoreIdentifierValidator::user(['username' => 'synthetic.user', 'role' => $role, 'kader_id' => $kaderId]), $field);
        $this->assertDatabaseCount('users', 0);
    }

    /** @return array<string, array{string, ?int, string}> */
    public static function invalidRoles(): array
    {
        return [
            'other role' => ['pimpinan', null, 'role'],
            'kader without identity' => ['kader', null, 'kader_id'],
            'admin with identity' => ['admin', 999999, 'kader_id'],
            'missing identity' => ['kader', 999999, 'kader_id'],
        ];
    }

    public function test_kader_account_identity_is_unique_and_partial_username_update_keeps_the_identity(): void
    {
        $user = User::factory()->forKader()->create();

        $this->assertValidationRejects(fn () => CoreIdentifierValidator::user(['username' => 'synthetic.other', 'role' => 'kader', 'kader_id' => $user->kader_id]), 'kader_id');
        $this->assertSame(['username' => 'synthetic.changed'], CoreIdentifierValidator::user(['username' => ' Synthetic.Changed '], $user));
        $this->assertSame($user->kader_id, $user->fresh()->kader_id);
    }

    #[DataProvider('invalidNiks')]
    public function test_backend_requires_nik_to_be_a_string_of_sixteen_ascii_digits(mixed $value): void
    {
        $this->assertValidationRejects(fn () => CoreIdentifierValidator::plkb(['nik' => $value]), 'nik');
    }

    /** @return array<string, array{mixed}> */
    public static function invalidNiks(): array
    {
        return [
            'fifteen' => ['000000000000001'], 'seventeen' => ['00000000000000001'],
            'letter' => ['000000000000000x'], 'integer' => [1234567890123456],
            'arabic digit' => [str_repeat("\u{0660}", 16)], 'edge whitespace' => [' 0000000000000001 '],
        ];
    }

    public function test_nik_uniqueness_is_per_table_and_preserves_leading_zeroes(): void
    {
        $plkb = Plkb::factory()->create(['nik' => '0000000000000001']);
        $this->assertSame('0000000000000001', CoreIdentifierValidator::plkb(['nik' => $plkb->nik], $plkb)['nik']);
        $this->assertValidationRejects(fn () => CoreIdentifierValidator::plkb(['nik' => $plkb->nik]), 'nik');
        $kader = Kader::factory()->make(['nik' => $plkb->nik]);
        $this->assertSame($plkb->nik, CoreIdentifierValidator::kader($kader->getAttributes())['nik']);
    }

    public function test_nip_empty_is_null_and_partial_updates_keep_absent_values(): void
    {
        $plkb = Plkb::factory()->create(['nip' => '0000123']);
        $this->assertSame([], CoreIdentifierValidator::plkb([], $plkb));
        $this->assertSame(['nip' => null], CoreIdentifierValidator::plkb(['nip' => "\u{00A0}\t "], $plkb));
        $plkb->updateQuietly(['nip' => " \t\n"]);
        $this->assertNull($plkb->fresh()->nip);
        $plkb->update(['nip' => '0000123']);
        $this->assertSame('0000123', $plkb->fresh()->nip);
        $this->assertSame('0', CoreIdentifierValidator::plkb(['nip' => '0'], $plkb)['nip']);
    }

    public function test_nip_and_siga_lengths_types_and_uniqueness_are_validated(): void
    {
        $plkb = Plkb::factory()->create(['nip' => 'NIP-SINTETIS']);
        $this->assertValidationRejects(fn () => CoreIdentifierValidator::plkb(['nip' => $plkb->nip, 'nik' => '0000000000000002']), 'nip');
        $this->assertValidationRejects(fn () => CoreIdentifierValidator::plkb(['nip' => str_repeat('a', 31)], $plkb), 'nip');
        $this->assertValidationRejects(fn () => CoreIdentifierValidator::plkb(['nip' => 123], $plkb), 'nip');
        $group = KelompokKegiatan::factory()->create();
        $this->assertSame($group->kode_kelompok, CoreIdentifierValidator::group(['kode_kelompok' => $group->kode_kelompok], $group)['kode_kelompok']);
        $this->assertValidationRejects(fn () => CoreIdentifierValidator::group(['kode_kelompok' => str_repeat('a', 101)], $group), 'kode_kelompok');
        $this->assertValidationRejects(fn () => CoreIdentifierValidator::group(['kode_kelompok' => "\u{00A0}\t"], $group), 'kode_kelompok');
        $this->assertSame('0', CoreIdentifierValidator::group(['kode_kelompok' => '0'], $group)['kode_kelompok']);
    }

    public function test_group_backend_rejects_forged_hierarchy_and_partial_update_merges_existing_parent(): void
    {
        $rt = Rt::factory()->create();
        $group = KelompokKegiatan::factory()->create(['desa_kelurahan_kode' => $rt->rw->desa_kelurahan_kode, 'rw_id' => $rt->rw_id, 'rt_id' => $rt->id]);
        $other = DesaKelurahan::factory()->create();

        $this->assertValidationRejects(fn () => CoreIdentifierValidator::group(['desa_kelurahan_kode' => $other->kode], $group), 'rw_id');
        $this->assertValidationRejects(fn () => CoreIdentifierValidator::group(['rw_id' => null], $group), 'rw_id');
        $this->assertSame(['kode_kelompok' => 'SINTETIS-CHANGED'], CoreIdentifierValidator::group(['kode_kelompok' => 'SINTETIS-CHANGED'], $group));
        $this->assertSame($rt->rw_id, $group->fresh()->rw_id);
    }

    public function test_domicile_backend_checks_hierarchy_without_limiting_to_balai(): void
    {
        $kader = Kader::factory()->create();
        $other = DesaKelurahan::factory()->create();

        $this->assertValidationRejects(fn () => CoreIdentifierValidator::kader(['desa_kelurahan_domisili_kode' => $other->kode], $kader), 'desa_kelurahan_domisili_kode');
        $this->assertSame(['nik' => $kader->nik], CoreIdentifierValidator::kader(['nik' => $kader->nik], $kader));
        $this->assertSame($kader->desa_kelurahan_domisili_kode, $kader->fresh()->desa_kelurahan_domisili_kode);
    }

    public function test_optional_foreign_keys_normalize_explicit_empty_values_to_null(): void
    {
        $user = User::factory()->create();
        $group = KelompokKegiatan::factory()->create();

        $this->assertSame(['kader_id' => null], CoreIdentifierValidator::user(['kader_id' => " \t "], $user));
        $this->assertSame(['rw_id' => null, 'rt_id' => null], CoreIdentifierValidator::group(['rw_id' => " \t ", 'rt_id' => ''], $group));
    }

    public function test_malformed_parent_values_produce_validation_errors_instead_of_query_errors(): void
    {
        $rt = Rt::factory()->create();
        $group = KelompokKegiatan::factory()->create();
        $kader = Kader::factory()->create();

        $this->assertValidationRejects(fn () => CoreIdentifierValidator::group(['desa_kelurahan_kode' => ['forged'], 'rw_id' => $rt->rw_id], $group), 'desa_kelurahan_kode');
        $this->assertValidationRejects(fn () => CoreIdentifierValidator::group(['rw_id' => ['forged'], 'rt_id' => $rt->id], $group), 'rw_id');
        $this->assertValidationRejects(fn () => CoreIdentifierValidator::kader(['provinsi_domisili_kode' => ['forged']], $kader), 'provinsi_domisili_kode');
    }

    public function test_siga_duplicate_is_rejected_and_maximum_text_lengths_are_accepted(): void
    {
        $first = KelompokKegiatan::factory()->create();
        $second = KelompokKegiatan::factory()->create();
        $plkb = Plkb::factory()->create();

        $this->assertValidationRejects(fn () => CoreIdentifierValidator::group(['kode_kelompok' => $first->kode_kelompok], $second), 'kode_kelompok');
        $this->assertSame(str_repeat('s', 100), CoreIdentifierValidator::group(['kode_kelompok' => str_repeat('s', 100)], $second)['kode_kelompok']);
        $this->assertSame(str_repeat('0', 30), CoreIdentifierValidator::plkb(['nip' => str_repeat('0', 30)], $plkb)['nip']);
        $this->assertSame($second->kode_kelompok, $second->fresh()->kode_kelompok);
    }

    private function assertValidationRejects(Closure $operation, string $field): void
    {
        try {
            $operation();
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());

            return;
        }

        $this->fail('The backend accepted an invalid identifier.');
    }
}
