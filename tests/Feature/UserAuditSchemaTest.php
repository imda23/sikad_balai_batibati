<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Kader;
use App\Models\User;
use Closure;
use Database\Seeders\DatabaseSeeder;
use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class UserAuditSchemaTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(Schema::hasColumns('users', ['username', 'kader_id', 'role', 'status_aktif', 'wajib_ganti_password']));
        $this->assertTrue(Schema::hasColumns('audit_logs', ['user_id', 'aksi', 'data_sebelum', 'data_sesudah']));
    }

    #[DataProvider('invalidAccounts')]
    public function test_invalid_account_insert_is_rejected(string $role, int $identity, int $errorCode): void
    {
        $kader = Kader::factory()->create();
        User::factory()->forKader($kader)->create();
        $ids = [null, $kader->id, 999999];
        $payload = User::factory()->raw(['role' => $role, 'kader_id' => $ids[$identity]]);

        $this->assertDatabaseRejects(fn () => DB::table('users')->insert($payload), $errorCode);
        $this->assertSame(1, User::query()->count());
    }

    #[DataProvider('invalidAccounts')]
    public function test_invalid_account_update_is_rejected(string $role, int $identity, int $errorCode): void
    {
        $kader = Kader::factory()->create();
        User::factory()->forKader($kader)->create();
        $admin = User::factory()->create();
        $ids = [null, $kader->id, 999999];

        $this->assertDatabaseRejects(fn () => DB::table('users')->where('id', $admin->id)->update([
            'role' => $role, 'kader_id' => $ids[$identity],
        ]), $errorCode);
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertNull($admin->fresh()->kader_id);
    }

    /** @return array<string, array{string, int, int}> */
    public static function invalidAccounts(): array
    {
        return [
            'admin linked to kader' => ['admin', 1, 3819],
            'kader without identity' => ['kader', 0, 3819],
            'kader identity missing' => ['kader', 2, 1452],
            'kader already linked' => ['kader', 1, 1062],
        ];
    }

    public function test_multiple_admins_and_one_account_per_kader_are_valid(): void
    {
        User::factory()->count(2)->create();
        $user = User::factory()->forKader()->create();

        $this->assertSame(3, User::query()->count());
        $this->assertTrue($user->kader->user->is($user));
        $this->assertFalse($user->status_aktif);
        $this->assertTrue($user->wajib_ganti_password);
        $this->assertNull($user->remember_token);
    }

    public function test_security_flags_are_not_mass_assignable(): void
    {
        $user = User::factory()->create();
        $user->fill(['role' => 'kader', 'kader_id' => 999999, 'status_aktif' => true, 'wajib_ganti_password' => false]);
        $user->save();

        $this->assertSame('admin', $user->fresh()->role);
        $this->assertNull($user->fresh()->kader_id);
        $this->assertFalse($user->fresh()->status_aktif);
        $this->assertTrue($user->fresh()->wajib_ganti_password);
    }

    public function test_audit_actor_relationship_and_json_are_preserved(): void
    {
        $user = User::factory()->create();
        $audit = AuditLog::factory()->for($user, 'user')->create();
        $system = AuditLog::factory()->create();

        $this->assertTrue($audit->fresh()->user->is($user));
        $this->assertTrue($user->auditLogs->sole()->is($audit));
        $this->assertSame(['status_aktif' => true], $audit->fresh()->data_sesudah);
        $this->assertNull($system->user_id);
    }

    public function test_audit_update_is_rejected_without_mutating_the_row(): void
    {
        $audit = AuditLog::factory()->create();
        $original = $audit->aksi;
        $this->assertAuditRejects(fn () => $audit->forceFill(['aksi' => 'changed'])->save());
        $this->assertSame($original, $audit->fresh()->aksi);
    }

    public function test_audit_delete_is_rejected_without_removing_the_row(): void
    {
        $audit = AuditLog::factory()->create();
        $this->assertAuditRejects(fn () => $audit->delete());
        $this->assertModelExists($audit);
    }

    public function test_audit_timestamp_round_trips_the_wita_instant(): void
    {
        $this->travelTo(Carbon::parse('2026-11-11T16:00:00+00:00'));
        $audit = AuditLog::factory()->create();
        $stored = DB::table('audit_logs')->where('id', $audit->id)->selectRaw('UNIX_TIMESTAMP(created_at) AS epoch')->first();

        $this->assertSame((new DateTimeImmutable('2026-11-11T16:00:00+00:00'))->getTimestamp(), (int) $stored->epoch);
        $this->assertSame('2026-11-11 16:00:00', $audit->fresh()->created_at->utc()->format('Y-m-d H:i:s'));
    }

    public function test_database_session_uses_explicit_wita_offset(): void
    {
        $this->assertSame('+08:00', DB::selectOne('SELECT @@session.time_zone AS zone')->zone);
    }

    public function test_default_seeder_does_not_provision_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(0, User::query()->count());
    }

    public function test_quiet_audit_mutations_are_also_rejected(): void
    {
        $audit = AuditLog::factory()->create();
        $original = $audit->aksi;
        $this->assertAuditRejects(fn () => $audit->forceFill(['aksi' => 'changed'])->saveQuietly());
        $this->assertSame($original, $audit->fresh()->aksi);
        $this->assertAuditRejects(fn () => $audit->deleteQuietly());
        $this->assertModelExists($audit);
    }

    public function test_users_referenced_by_audit_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        AuditLog::factory()->for($user, 'user')->create();
        $this->assertDatabaseRejects(fn () => DB::table('users')->where('id', $user->id)->delete(), 1451);
        $this->assertModelExists($user);
    }

    #[DataProvider('instanceCounterMutations')]
    public function test_counter_methods_cannot_mutate_audit_instances(string $method, array $arguments): void
    {
        $audit = AuditLog::factory()->create();
        $original = $audit->aksi;

        $this->assertAuditRejects(fn () => $audit->{$method}(...$arguments));
        $this->assertSame($original, $audit->fresh()->aksi);
    }

    /** @return array<string, array{string, list<mixed>}> */
    public static function instanceCounterMutations(): array
    {
        return [
            'increment extra' => ['increment', ['id', 0, ['aksi' => 'changed']]],
            'decrement extra' => ['decrement', ['id', 0, ['aksi' => 'changed']]],
            'increment quiet extra' => ['incrementQuietly', ['id', 0, ['aksi' => 'changed']]],
            'decrement quiet extra' => ['decrementQuietly', ['id', 0, ['aksi' => 'changed']]],
            'increment each extra' => ['incrementEach', [['id' => 0], ['aksi' => 'changed']]],
            'decrement each extra' => ['decrementEach', [['id' => 0], ['aksi' => 'changed']]],
            'increment each quiet extra' => ['incrementEachQuietly', [['id' => 0], ['aksi' => 'changed']]],
            'decrement each quiet extra' => ['decrementEachQuietly', [['id' => 0], ['aksi' => 'changed']]],
        ];
    }

    public function test_existing_accounts_prevent_automatic_schema_transformation(): void
    {
        User::factory()->create();
        $files = glob(database_path('migrations/*_align_users_with_balai_accounts.php'));
        $this->assertCount(1, $files);
        $migration = require $files[0];

        $this->expectException(RuntimeException::class);
        $migration->up();
    }

    public function test_all_fourteen_core_tables_are_available(): void
    {
        foreach (['provinsi', 'kabupaten_kota', 'kecamatan', 'desa_kelurahan', 'rw', 'rt', 'plkb',
            'penugasan_plkb', 'kader', 'penugasan_kader_wilayah', 'kelompok_kegiatan', 'keanggotaan_poktan',
            'users', 'audit_logs'] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
    }

    private function assertDatabaseRejects(Closure $operation, int $errorCode): void
    {
        try {
            $operation();
        } catch (QueryException $exception) {
            $this->assertSame($errorCode, $exception->errorInfo[1]);

            return;
        }
        $this->fail('The database accepted an invalid account relationship.');
    }

    private function assertAuditRejects(Closure $operation): void
    {
        try {
            $operation();
        } catch (LogicException) {
            $this->addToAssertionCount(1);

            return;
        }
        $this->fail('The audit instance accepted a forbidden mutation.');
    }
}
