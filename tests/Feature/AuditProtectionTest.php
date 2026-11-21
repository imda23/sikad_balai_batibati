<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuditProtectionTest extends TestCase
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

    #[DataProvider('mutations')]
    public function test_database_rejects_raw_update_delete_upsert_and_replace(string $kind): void
    {
        $audit = AuditLog::factory()->create();
        $values = $audit->getAttributes();
        $values['aksi'] = 'changed';
        try {
            match ($kind) {
                'update' => DB::table('audit_logs')->where('id', $audit->id)->update(['aksi' => 'changed']),
                'delete' => DB::table('audit_logs')->where('id', $audit->id)->delete(),
                'upsert' => DB::table('audit_logs')->upsert([$values], ['id'], ['aksi']),
                'replace' => DB::statement('REPLACE INTO audit_logs (id, actor_username_snapshot, aksi, nama_entitas, id_entitas) VALUES (?, ?, ?, ?, ?)', [$audit->id, 'system:synthetic', 'changed', 'fixture', 'synthetic-1']),
            };
        } catch (QueryException $exception) {
            $this->assertSame('45000', $exception->errorInfo[0]);
            $this->assertSame('synthetic', $audit->fresh()->aksi);
            $this->assertDatabaseCount('audit_logs', 1);

            return;
        }
        $this->fail('The database must reject mutation of existing audit history.');
    }

    /** @return array<string, array{string}> */
    public static function mutations(): array
    {
        return ['raw update' => ['update'], 'raw delete' => ['delete'], 'upsert conflict' => ['upsert'], 'replace conflict' => ['replace']];
    }

    public function test_restricted_runtime_identity_can_insert_select_but_cannot_mutate_or_disable_guards(): void
    {
        $this->beforeTruncatingDatabase();
        $owner = DB::connection()->getPdo();
        $username = 'audit_probe_'.bin2hex(random_bytes(6));
        $password = bin2hex(random_bytes(32));
        $account = $owner->quote($username)."@'%'";
        $created = false;
        try {
            $owner->exec('CREATE USER '.$account.' IDENTIFIED BY '.$owner->quote($password));
            $created = true;
            $owner->exec('GRANT SELECT, INSERT ON `db_sikad_balai_testing`.`audit_logs` TO '.$account);
            $config = DB::connection()->getConfig();
            $runtime = new \PDO('mysql:host='.$config['host'].';port='.$config['port'].';dbname=db_sikad_balai_testing;charset=utf8mb4', $username, $password, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
            $runtime->exec("INSERT INTO audit_logs (actor_username_snapshot, aksi, nama_entitas, id_entitas) VALUES ('system:synthetic', 'synthetic', 'fixture', 'synthetic-1')");
            $this->assertSame(1, (int) $runtime->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn());
            foreach (["UPDATE audit_logs SET aksi = 'changed'", 'DELETE FROM audit_logs', 'TRUNCATE TABLE audit_logs', 'DROP TRIGGER audit_logs_deny_update', 'ALTER TABLE audit_logs ADD COLUMN forbidden INT', 'DROP TABLE audit_logs'] as $sql) {
                $denied = false;
                try {
                    $runtime->exec($sql);
                } catch (\PDOException $exception) {
                    $denied = in_array($exception->getCode(), ['42000', '45000'], true);
                }
                $this->assertTrue($denied, 'Runtime must not alter audit history or its protection.');
            }
            $this->assertSame(1, (int) $runtime->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn());
        } catch (\PDOException) {
            $this->fail('The isolated synthetic runtime privilege probe could not complete.');
        } finally {
            unset($runtime, $password);
            if ($created) {
                $owner->exec('DROP USER '.$account);
            }
        }
    }

    public function test_database_protects_audit_history_at_the_retention_boundary(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 21)->startOfDay());
        $cutoff = now()->subYears(2);
        $older = AuditLog::factory()->create(['created_at' => $cutoff->copy()->subSecond()]);
        $boundary = AuditLog::factory()->create(['created_at' => $cutoff]);
        $newer = AuditLog::factory()->create(['created_at' => $cutoff->copy()->addSecond()]);

        foreach ([$older, $boundary, $newer] as $audit) {
            try {
                DB::table('audit_logs')->where('id', $audit->id)->delete();
                $this->fail('Audit history must not be pruned by the application connection.');
            } catch (QueryException $exception) {
                $this->assertSame('45000', $exception->errorInfo[0]);
            }
        }

        $this->assertSame([$older->id, $boundary->id, $newer->id], AuditLog::query()->orderBy('created_at')->pluck('id')->all());
    }

    public function test_guard_migration_can_be_reversed_and_reinstalled_on_testing_database(): void
    {
        $this->beforeTruncatingDatabase();
        $migration = require database_path('migrations/2026_11_14_103620_protect_audit_logs_from_mutation.php');
        try {
            $migration->down();
            $this->assertCount(0, DB::select("SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND EVENT_OBJECT_TABLE = 'audit_logs'"));
            $migration->up();
            $this->assertCount(2, DB::select("SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND EVENT_OBJECT_TABLE = 'audit_logs'"));
        } finally {
            $migration->down();
            $migration->up();
        }
    }
}
