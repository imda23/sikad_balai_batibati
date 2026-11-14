<?php

namespace Tests\Feature;

use App\AuditFailure;
use App\AuditService;
use App\Models\AuditLog;
use App\Models\Kader;
use App\Models\KelompokKegiatan;
use App\Models\Plkb;
use App\Models\User;
use App\PinnedMySqlConnection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuditServiceTest extends TestCase
{
    use DatabaseTruncation;

    protected function beforeTruncatingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
    }

    /** @return list<string> */
    protected function connectionsToTruncate(): array
    {
        return ['mysql'];
    }

    protected function tearDown(): void
    {
        try {
            if (isset($this->app)) {
                $this->beforeTruncatingDatabase();
                $this->truncateTablesForAllConnections();
            }
        } finally {
            parent::tearDown();
        }
    }

    private function atomic(callable $callback): mixed
    {
        $root = DB::connection();
        $config = array_replace($root->getConfig(), ['name' => 'audit_test']);
        $pinned = new PinnedMySqlConnection($root->getPdo(), $root->getDatabaseName(), $root->getTablePrefix(), $config);
        config(['database.connections.audit_test' => $config]);
        DB::extend('audit_test', static fn (): PinnedMySqlConnection => $pinned);
        try {
            return DB::connection('audit_test')->transaction($callback);
        } finally {
            $pinned->closeForCleanup();
            DB::purge('audit_test');
            DB::forgetExtension('audit_test');
        }
    }

    public function test_actor_and_entity_are_derived_and_audit_commits_with_domain(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status_aktif' => true]);
        $this->actingAs($user);
        $audit = $this->atomic(function () use ($user): AuditLog {
            $current = User::on('audit_test')->findOrFail($user->id);
            $current->update(['name' => 'Sintetis Baru']);

            return app(AuditService::class)->record($current, 'account.updated', ['status_aktif' => true], ['status_aktif' => true], 'Koreksi sintetis', $user);
        });
        $this->assertSame($user->id, $audit->user_id);
        $this->assertSame($user->username, $audit->actor_username_snapshot);
        $this->assertSame('users', $audit->nama_entitas);
        $this->assertSame((string) $user->id, $audit->id_entitas);
        $this->assertSame('Sintetis Baru', $user->fresh()->name);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_service_refuses_write_outside_transaction(): void
    {
        $user = User::factory()->create(['status_aktif' => true]);
        $this->actingAs($user);
        $this->expectException(AuditFailure::class);
        app(AuditService::class)->record($user, 'account.updated', null, [], null, $user);
    }

    public function test_silent_audit_veto_rolls_back_domain(): void
    {
        $user = User::factory()->create(['name' => 'Sintetis Awal', 'status_aktif' => true]);
        $this->actingAs($user);
        AuditLog::creating(static fn (): bool => false);
        try {
            $this->atomic(function () use ($user): void {
                $current = User::on('audit_test')->findOrFail($user->id);
                $current->update(['name' => 'Sintetis Baru']);
                app(AuditService::class)->record($current, 'account.updated', null, [], null, $user);
            });
        } catch (AuditFailure $failure) {
            $this->assertNull($failure->getPrevious());
            $this->assertSame('Sintetis Awal', $user->fresh()->name);
            $this->assertDatabaseCount('audit_logs', 0);

            return;
        }
        $this->fail('Silent audit veto must roll back the domain transaction.');
    }

    public function test_invalid_hmac_key_rolls_back_domain_without_raw_exception(): void
    {
        config(['audit.hmac_key' => null]);
        $user = User::factory()->create(['name' => 'Sintetis Awal', 'status_aktif' => true]);
        $this->actingAs($user);
        try {
            $this->atomic(function () use ($user): void {
                $current = User::on('audit_test')->findOrFail($user->id);
                $current->update(['name' => 'Sintetis Baru']);
                app(AuditService::class)->record($current, 'account.updated', null, ['nik' => '0000001234567890'], null, $user);
            });
        } catch (AuditFailure $failure) {
            $this->assertNull($failure->getPrevious());
            $this->assertSame('Sintetis Awal', $user->fresh()->name);
            $this->assertDatabaseCount('audit_logs', 0);

            return;
        }
        $this->fail('Missing HMAC key must roll back the domain transaction.');
    }

    public function test_spoofed_actor_is_rejected(): void
    {
        $user = User::factory()->create(['status_aktif' => true]);
        $other = User::factory()->create(['status_aktif' => true]);
        $this->actingAs($user);
        $this->expectException(AuditFailure::class);
        $this->atomic(function () use ($user, $other): void {
            app(AuditService::class)->record(User::on('audit_test')->findOrFail($user->id), 'account.updated', null, [], null, $other);
        });
    }

    public function test_inactive_actor_and_guest_system_spoof_are_rejected(): void
    {
        $user = User::factory()->create(['status_aktif' => false]);
        $this->actingAs($user);
        $this->expectException(AuditFailure::class);
        $this->atomic(function () use ($user): void {
            app(AuditService::class)->record(User::on('audit_test')->findOrFail($user->id), 'account.updated', null, [], null, $user);
        });
    }

    /** @return array<string, array{class-string<Model>, string, string}> */
    public static function domainContacts(): array
    {
        return ['Kader' => [Kader::class, 'no_telepon', 'alamat_lengkap_tambahan'],
            'PLKB' => [Plkb::class, 'no_hp', 'alamat'],
            'ketua kelompok' => [KelompokKegiatan::class, 'no_hp_ketua', 'alamat_sekretariat']];
    }

    #[DataProvider('domainContacts')]
    public function test_domain_contacts_remain_intact_while_audit_is_masked(string $model, string $phone, string $address): void
    {
        $user = User::factory()->create(['status_aktif' => true]);
        $this->actingAs($user);
        $before = [$phone => '000011112233', $address => 'Rumah Sintetis A'];
        $after = [$phone => '000099992233', $address => 'Rumah Sintetis B'];
        $subject = $model::factory()->create($before);
        $audit = $this->atomic(function () use ($subject, $user, $before, $after): AuditLog {
            $current = $subject::on('audit_test')->findOrFail($subject->getKey());
            $current->update($after);

            return app(AuditService::class)->record($current, 'contact.updated', $before, $after, 'Koreksi '.$after[array_key_last($after)], $user);
        });
        $stored = $audit->fresh()->data_sesudah;
        $this->assertSame('****2233', $stored[$phone]['nilai']);
        $this->assertSame('[alamat disamarkan]', $stored[$address]['nilai']);
        $this->assertTrue($stored[$phone]['berubah']);
        $this->assertTrue($stored[$address]['berubah']);
        $this->assertTrue($subject->fresh()->getAttribute($phone) === $after[$phone]);
        $this->assertTrue($subject->fresh()->getAttribute($address) === $after[$address]);
        $raw = json_encode($audit->fresh()->toArray(), JSON_THROW_ON_ERROR);
        foreach ([...array_values($before), ...array_values($after)] as $value) {
            $this->assertFalse(str_contains($raw, $value));
        }
    }

    public function test_guest_cannot_impersonate_a_system_actor(): void
    {
        $user = User::factory()->create(['status_aktif' => true]);
        $this->expectException(AuditFailure::class);
        $this->atomic(function () use ($user): void {
            app(AuditService::class)->record(User::on('audit_test')->findOrFail($user->id), 'account.updated', null, [], null, systemActor: 'system:bootstrap');
        });
    }

    public function test_actor_snapshot_uses_database_username_instead_of_client_state(): void
    {
        $user = User::factory()->create(['status_aktif' => true]);
        $this->actingAs($user);
        $user->username = 'forged_client';
        $audit = $this->atomic(function () use ($user): AuditLog {
            return app(AuditService::class)->record(User::on('audit_test')->findOrFail($user->id), 'account.updated', null, [], null, $user);
        });
        $this->assertSame($user->fresh()->username, $audit->actor_username_snapshot);
    }
}
