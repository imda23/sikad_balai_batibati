<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CoreSchemaCheckpointTest extends TestCase
{
    private string $prefix;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $metadata = DB::selectOne('SELECT DATABASE() AS name');
        $this->assertSame('db_sikad_balai_testing', $metadata->name);
        $this->prefix = 'f102_review_'.bin2hex(random_bytes(5));
        $this->beforeApplicationDestroyed(function (): void {
            foreach (['users', 'kader', 'audit'] as $suffix) {
                DB::statement('DROP TABLE IF EXISTS '.$this->table($suffix));
            }
        });
    }

    #[DataProvider('invalidAccounts')]
    public function test_account_integrity_rejects_invalid_rows(string $role, ?int $kaderId, int $errorCode): void
    {
        $kader = $this->table('kader');
        $users = $this->table('users');
        DB::statement("CREATE TABLE {$kader} (id BIGINT UNSIGNED PRIMARY KEY) ENGINE=InnoDB");
        DB::statement("CREATE TABLE {$users} (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            role ENUM('admin', 'kader') NOT NULL,
            kader_id BIGINT UNSIGNED NULL UNIQUE,
            FOREIGN KEY (kader_id) REFERENCES {$kader}(id),
            CHECK ((role = 'admin' AND kader_id IS NULL) OR (role = 'kader' AND kader_id IS NOT NULL))
        ) ENGINE=InnoDB");
        DB::table($kader)->insert(['id' => 1]);
        DB::table($users)->insert(['role' => 'kader', 'kader_id' => 1]);
        try {
            DB::table($users)->insert(['role' => $role, 'kader_id' => $kaderId]);
        } catch (QueryException $exception) {
            $this->assertSame($errorCode, $exception->errorInfo[1]);
            $this->assertSame(1, DB::table($users)->count());

            return;
        }
        $this->fail('The database accepted an invalid account relationship.');
    }

    /** @return array<string, array{string, ?int, int}> */
    public static function invalidAccounts(): array
    {
        return [
            'admin linked to kader' => ['admin', 1, 3819],
            'kader without identity' => ['kader', null, 3819],
            'kader identity missing' => ['kader', 999, 1452],
            'kader identity already linked' => ['kader', 1, 1062],
        ];
    }

    public function test_existing_audit_instance_cannot_be_updated(): void
    {
        $audit = $this->auditFixture();
        $this->assertAuditMutationRejected(fn () => $audit->forceFill(['aksi' => 'changed'])->save());
        $this->assertSame('synthetic', DB::table($this->table('audit'))->where('id', 1)->value('aksi'));
    }

    public function test_existing_audit_instance_cannot_be_deleted(): void
    {
        $audit = $this->auditFixture();
        $this->assertAuditMutationRejected(fn () => $audit->delete());
        $this->assertSame(1, DB::table($this->table('audit'))->count());
    }

    private function auditFixture(): AuditLog
    {
        $table = $this->table('audit');
        DB::statement("CREATE TABLE {$table} (
            id BIGINT UNSIGNED PRIMARY KEY,
            aksi VARCHAR(100) NOT NULL,
            updated_at TIMESTAMP NULL
        ) ENGINE=InnoDB");
        DB::table($table)->insert(['id' => 1, 'aksi' => 'synthetic']);
        $model = new AuditLog;
        $model->setTable($table);
        $model->timestamps = false;

        return $model->newQuery()->findOrFail(1);
    }

    private function assertAuditMutationRejected(Closure $operation): void
    {
        try {
            $operation();
        } catch (LogicException) {
            $this->addToAssertionCount(1);

            return;
        }
        $this->fail('The audit instance accepted a forbidden mutation.');
    }

    private function table(string $suffix): string
    {
        return $this->prefix.'_'.$suffix;
    }
}
