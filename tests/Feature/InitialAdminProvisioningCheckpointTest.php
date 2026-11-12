<?php

namespace Tests\Feature;

use App\Actions\ProvisionInitialAdmin;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class InitialAdminProvisioningCheckpointTest extends TestCase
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

    public function test_reviewed_initial_admin_command_is_available(): void
    {
        $this->assertCommandAvailable();
    }

    public function test_noninteractive_command_cannot_provision_or_expose_credentials(): void
    {
        $this->assertCommandAvailable();

        $exitCode = Artisan::call('balai:provision-admin', ['username' => 'synthetic.admin', '--no-interaction' => true]);

        $this->assertSame(1, $exitCode);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    #[DataProvider('existingAdminStatuses')]
    public function test_existing_admin_is_never_recreated_or_reset(bool $active): void
    {
        $existing = User::factory()->create(['status_aktif' => $active]);
        $hash = $existing->password;
        $provisioner = $this->provisioner();

        try {
            $provisioner->handle('synthetic.new');
        } catch (DomainException $exception) {
            $this->assertSame('Initial Admin already exists.', $exception->getMessage());
            $this->assertDatabaseCount('users', 1);
            $this->assertDatabaseCount('audit_logs', 0);
            $this->assertTrue(hash_equals($hash, $existing->fresh()->password));
            $this->assertSame($active, $existing->fresh()->status_aktif);

            return;
        }

        $this->fail('Initial provisioning must not replace or reset an existing Admin.');
    }

    /** @return array<string, array{bool}> */
    public static function existingAdminStatuses(): array
    {
        return ['active' => [true], 'inactive' => [false]];
    }

    #[DataProvider('invalidUsernames')]
    public function test_invalid_username_is_rejected_without_account_or_audit(mixed $username): void
    {
        $provisioner = $this->provisioner();

        try {
            $provisioner->handle($username);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('username', $exception->errors());
            $this->assertDatabaseCount('users', 0);
            $this->assertDatabaseCount('audit_logs', 0);

            return;
        }

        $this->fail('Invalid bootstrap username must be rejected.');
    }

    /** @return array<string, array{mixed}> */
    public static function invalidUsernames(): array
    {
        return ['two' => ['ab'], 'thirty one' => [str_repeat('a', 31)], 'middle space' => ['synthetic admin'], 'blank' => [" \t "], 'non string' => [123]];
    }

    public function test_normalized_username_collision_does_not_promote_a_kader(): void
    {
        $existing = User::factory()->forKader()->create(['username' => 'synthetic.admin']);
        $hash = $existing->password;
        $provisioner = $this->provisioner();

        try {
            $provisioner->handle(' SYNTHETIC.ADMIN ');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('username', $exception->errors());
            $this->assertSame('kader', $existing->fresh()->role);
            $this->assertTrue(hash_equals($hash, $existing->fresh()->password));
            $this->assertDatabaseCount('users', 1);
            $this->assertDatabaseCount('audit_logs', 0);

            return;
        }

        $this->fail('A username collision must not promote or overwrite an existing account.');
    }

    public function test_audit_failure_rolls_back_initial_admin_creation(): void
    {
        $provisioner = $this->provisioner();
        Event::listen('eloquent.creating: '.AuditLog::class, static function (AuditLog $audit): never {
            throw new RuntimeException('Synthetic audit sink failure.');
        });

        try {
            $provisioner->handle('synthetic.admin');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('users', 0);
            $this->assertDatabaseCount('audit_logs', 0);
            $this->assertSame(0, DB::transactionLevel());

            return;
        }

        $this->fail('Audit failure must prevent initial account creation.');
    }

    public function test_nested_transaction_is_rejected_before_provisioning(): void
    {
        $provisioner = $this->provisioner();
        DB::beginTransaction();
        try {
            try {
                $provisioner->handle('synthetic.admin');
            } catch (LogicException) {
                $this->assertSame(1, DB::transactionLevel());
                $this->assertDatabaseCount('users', 0);
                $this->assertDatabaseCount('audit_logs', 0);

                return;
            }

            $this->fail('Bootstrap must not hand out credentials before an outer transaction commits.');
        } finally {
            DB::rollBack();
        }
    }

    public function test_initial_account_and_safe_audit_commit_before_one_time_password_is_consumed(): void
    {
        $provisioner = $this->provisioner();

        $credentials = $provisioner->handle(' SYNTHETIC.ADMIN ');

        $this->assertSame(0, DB::transactionLevel());
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('audit_logs', 1);
        $user = User::query()->sole();
        $this->assertSame('synthetic.admin', $user->username);
        $this->assertSame('admin', $user->role);
        $this->assertNull($user->kader_id);
        $this->assertTrue($user->status_aktif);
        $this->assertTrue($user->wajib_ganti_password);
        $this->assertNull($user->email);
        $this->assertNull($user->remember_token);
        $password = $credentials->consumeTemporaryPassword();
        $this->assertTrue(strlen($password) >= 12);
        $this->assertTrue(Hash::check($password, $user->password));
        $audit = AuditLog::query()->sole();
        $this->assertNull($audit->user_id);
        $this->assertSame('system:bootstrap', $audit->actor_username_snapshot);
        $this->assertSame('users', $audit->nama_entitas);
        $this->assertSame((string) $user->id, $audit->id_entitas);
        $this->assertSame(['role' => 'admin', 'status_aktif' => true, 'wajib_ganti_password' => true], $audit->data_sesudah);
        $serialized = json_encode($audit->getAttributes(), JSON_THROW_ON_ERROR);
        $this->assertFalse(str_contains($serialized, $password));
        $this->assertFalse(str_contains($serialized, $user->password));
        $this->expectException(LogicException::class);
        $credentials->consumeTemporaryPassword();
    }

    public function test_default_seeder_does_not_provision_an_account(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_admin_ui_cannot_create_another_admin(): void
    {
        $actor = User::factory()->create(['status_aktif' => true]);

        $this->assertFalse(Gate::forUser($actor)->allows('create', User::class));
    }

    private function assertCommandAvailable(): void
    {
        $this->assertTrue(array_key_exists('balai:provision-admin', Artisan::all()), 'Reviewed initial Admin command has not been implemented.');
    }

    private function provisioner(): ProvisionInitialAdmin
    {
        $this->assertTrue(class_exists(ProvisionInitialAdmin::class), 'Reviewed initial Admin action has not been implemented.');

        return $this->app->make(ProvisionInitialAdmin::class);
    }
}
