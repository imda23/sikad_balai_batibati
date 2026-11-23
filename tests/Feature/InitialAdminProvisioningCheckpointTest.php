<?php

namespace Tests\Feature;

use App\Actions\ProvisionInitialAdmin;
use App\InitialAdminCredentials;
use App\InitialAdminProvisioningFailure;
use App\Models\AuditLog;
use App\Models\User;
use App\ProvisioningTerminal;
use Database\Seeders\DatabaseSeeder;
use DomainException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use LogicException;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Console\Exception\InvalidOptionException;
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
        $terminal = Mockery::mock(ProvisioningTerminal::class);
        $terminal->shouldNotReceive('isInteractive');
        $terminal->shouldNotReceive('present');
        $this->app->instance(ProvisioningTerminal::class, $terminal);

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

    public function test_web_context_cannot_use_bootstrap_action(): void
    {
        $this->provisioner();
        $application = Mockery::mock(Application::class);
        $application->shouldReceive('runningInConsole')->once()->andReturn(false);
        $action = new ProvisionInitialAdmin($this->app['db'], $application, $this->app['config']);

        $this->expectException(LogicException::class);
        $action->handle('synthetic.admin');
    }

    public function test_busy_lock_does_not_create_an_account_and_is_not_released_by_another_session(): void
    {
        $action = $this->provisioner();
        config(['database.connections.bootstrap_holder' => config('database.connections.mysql')]);
        $holder = DB::connection('bootstrap_holder');
        $this->assertSame('db_sikad_balai_testing', $holder->selectOne('SELECT DATABASE() AS name')->name);
        $name = ProvisionInitialAdmin::lockName($holder->getDatabaseName());
        $this->assertSame(1, (int) $holder->selectOne('SELECT GET_LOCK(?, 0) AS acquired', [$name])->acquired);
        try {
            try {
                $action->handle('synthetic.admin');
            } catch (DomainException $exception) {
                $this->assertSame('Initial Admin provisioning is already running.', $exception->getMessage());
                $this->assertDatabaseCount('users', 0);
                $this->assertDatabaseCount('audit_logs', 0);
                $owner = DB::selectOne('SELECT IS_USED_LOCK(?) AS owner', [$name])->owner;
                $this->assertSame((int) $holder->selectOne('SELECT CONNECTION_ID() AS id')->id, (int) $owner);

                return;
            }

            $this->fail('Busy bootstrap lock must reject the competing request.');
        } finally {
            $holder->selectOne('SELECT RELEASE_LOCK(?) AS released', [$name]);
            DB::purge('bootstrap_holder');
        }
    }

    public function test_lost_lock_before_write_is_rejected_without_partial_account(): void
    {
        $action = $this->provisioner();
        $name = ProvisionInitialAdmin::lockName(DB::connection()->getDatabaseName());
        Event::listen(TransactionBeginning::class, static function (TransactionBeginning $event) use ($name): void {
            $event->connection->selectOne('SELECT RELEASE_LOCK(?) AS released', [$name]);
        });

        try {
            $action->handle('synthetic.admin');
        } catch (InitialAdminProvisioningFailure $exception) {
            $this->assertFalse($exception->mayHaveCommitted);
            $this->assertDatabaseCount('users', 0);
            $this->assertDatabaseCount('audit_logs', 0);

            return;
        }

        $this->fail('Lost bootstrap lock must fail closed.');
    }

    public function test_reconnected_pdo_cannot_continue_under_a_lock_owned_by_the_old_session(): void
    {
        $action = $this->provisioner();
        Event::listen(TransactionBeginning::class, static function (TransactionBeginning $event): void {
            $event->connection->disconnect();
            $event->connection->reconnect();
        });

        try {
            $action->handle('synthetic.admin');
        } catch (InitialAdminProvisioningFailure $exception) {
            $this->assertFalse($exception->mayHaveCommitted);
            $this->assertDatabaseCount('users', 0);
            $this->assertDatabaseCount('audit_logs', 0);
            $this->assertSame(0, DB::transactionLevel());

            return;
        }

        $this->fail('A replacement PDO must not inherit advisory lock authority.');
    }

    public function test_credential_debug_json_serialization_and_clone_do_not_export_the_secret(): void
    {
        $credentials = $this->provisioner()->handle('synthetic.admin');
        ob_start();
        var_dump($credentials);
        $debug = ob_get_clean();
        $json = json_encode($credentials, JSON_THROW_ON_ERROR);
        $serialized = serialize($credentials);
        $copy = unserialize($serialized, ['allowed_classes' => [InitialAdminCredentials::class]]);
        $password = $credentials->consumeTemporaryPassword();

        $this->assertFalse(str_contains($debug.$json.$serialized, $password));
        try {
            $copy->consumeTemporaryPassword();
        } catch (LogicException) {
            $this->expectException(LogicException::class);
            clone $credentials;

            return;
        }

        $this->fail('Serialized credentials must not contain a recoverable secret.');
    }

    public function test_nonterminal_command_is_rejected_even_if_input_is_interactive(): void
    {
        $this->assertCommandAvailable();
        $terminal = Mockery::mock(ProvisioningTerminal::class);
        $terminal->shouldReceive('isInteractive')->once()->andReturn(false);
        $terminal->shouldNotReceive('present');
        $this->app->instance(ProvisioningTerminal::class, $terminal);

        $this->artisan('balai:provision-admin', ['username' => 'synthetic.admin'])->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_cancelled_confirmation_never_provisions_or_hands_out_credentials(): void
    {
        $this->assertCommandAvailable();
        $terminal = Mockery::mock(ProvisioningTerminal::class);
        $terminal->shouldReceive('isInteractive')->andReturn(true);
        $terminal->shouldNotReceive('present');
        $this->app->instance(ProvisioningTerminal::class, $terminal);

        $this->artisan('balai:provision-admin', ['username' => 'synthetic.admin'])
            ->expectsConfirmation('Buat Admin awal pada target ini?', 'no')->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_interactive_command_hands_out_password_only_after_real_commit(): void
    {
        $this->assertCommandAvailable();
        $terminal = Mockery::mock(ProvisioningTerminal::class);
        $terminal->shouldReceive('isInteractive')->andReturn(true);
        $terminal->shouldReceive('present')->once()->andReturnUsing(function (InitialAdminCredentials $credentials): void {
            $this->assertSame(0, DB::transactionLevel());
            config(['database.connections.bootstrap_reader' => config('database.connections.mysql')]);
            $reader = DB::connection('bootstrap_reader');
            try {
                $this->assertSame('db_sikad_balai_testing', $reader->selectOne('SELECT DATABASE() AS name')->name);
                $this->assertSame(1, $reader->table('users')->count());
                $this->assertSame(1, $reader->table('audit_logs')->count());
            } finally {
                DB::purge('bootstrap_reader');
            }
            $password = $credentials->consumeTemporaryPassword();
            $this->assertTrue(Hash::check($password, User::query()->sole()->password));
        });
        $this->app->instance(ProvisioningTerminal::class, $terminal);

        $this->artisan('balai:provision-admin', ['username' => ' SYNTHETIC.ADMIN '])
            ->expectsConfirmation('Buat Admin awal pada target ini?', 'yes')->assertExitCode(0);
    }

    public function test_terminal_handoff_failure_does_not_roll_back_or_reset_a_committed_account(): void
    {
        $this->assertCommandAvailable();
        $terminal = Mockery::mock(ProvisioningTerminal::class);
        $terminal->shouldReceive('isInteractive')->andReturn(true);
        $terminal->shouldReceive('present')->once()->andThrow(new RuntimeException('Synthetic terminal failure.'));
        $this->app->instance(ProvisioningTerminal::class, $terminal);
        Log::spy();

        $this->artisan('balai:provision-admin', ['username' => 'synthetic.admin'])
            ->expectsConfirmation('Buat Admin awal pada target ini?', 'yes')->assertExitCode(1);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('audit_logs', 1);
        Log::shouldNotHaveReceived('error');
    }

    public function test_audit_exception_details_are_not_exposed_and_lock_is_released_after_rollback(): void
    {
        $action = $this->provisioner();
        $canary = bin2hex(random_bytes(20));
        Event::listen('eloquent.creating: '.AuditLog::class, static function (AuditLog $audit) use ($canary): never {
            throw new RuntimeException($canary);
        });

        try {
            $action->handle('synthetic.admin');
        } catch (InitialAdminProvisioningFailure $exception) {
            $this->assertFalse(str_contains($exception->getMessage(), $canary));
            $this->assertNull($exception->getPrevious());
            $this->assertDatabaseCount('users', 0);
            $this->assertDatabaseCount('audit_logs', 0);
            $name = ProvisionInitialAdmin::lockName(DB::connection()->getDatabaseName());
            $this->assertNull(DB::selectOne('SELECT IS_USED_LOCK(?) AS owner', [$name])->owner);

            return;
        }

        $this->fail('Audit failure must be sanitized and release the bootstrap lock.');
    }

    #[DataProvider('forbiddenOptions')]
    public function test_password_role_and_force_options_are_not_accepted(string $option, mixed $value): void
    {
        $this->assertCommandAvailable();

        try {
            Artisan::call('balai:provision-admin', ['username' => 'synthetic.admin', $option => $value]);
        } catch (InvalidOptionException) {
            $this->assertDatabaseCount('users', 0);
            $this->assertDatabaseCount('audit_logs', 0);

            return;
        }

        $this->fail('Unsafe bootstrap override option must not be accepted.');
    }

    /** @return array<string, array{string, mixed}> */
    public static function forbiddenOptions(): array
    {
        return ['password' => ['--password', 'not-a-credential'], 'role' => ['--role', 'kader'], 'force' => ['--force', true]];
    }

    public function test_terminal_capability_lost_before_handoff_does_not_emit_a_password(): void
    {
        $this->assertCommandAvailable();
        $terminal = Mockery::mock(ProvisioningTerminal::class)->makePartial();
        $terminal->shouldReceive('isInteractive')->twice()->andReturn(true, false);
        $this->app->instance(ProvisioningTerminal::class, $terminal);

        $this->artisan('balai:provision-admin', ['username' => 'synthetic.admin'])
            ->expectsConfirmation('Buat Admin awal pada target ini?', 'yes')->assertExitCode(1);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_after_commit_failure_is_not_misreported_as_rollback_or_exposed(): void
    {
        $action = $this->provisioner();
        $canary = bin2hex(random_bytes(20));
        Event::listen('eloquent.created: '.AuditLog::class, static function (AuditLog $audit) use ($canary): void {
            $audit->getConnection()->afterCommit(static function () use ($canary): never {
                throw new RuntimeException($canary);
            });
        });

        try {
            $action->handle('synthetic.admin');
        } catch (InitialAdminProvisioningFailure $exception) {
            $this->assertTrue($exception->mayHaveCommitted);
            $this->assertFalse(str_contains($exception->getMessage(), $canary));
            $this->assertNull($exception->getPrevious());
            $this->assertDatabaseCount('users', 1);
            $this->assertDatabaseCount('audit_logs', 1);

            return;
        }

        $this->fail('An after-commit exception must not be treated as a completed handoff.');
    }

    #[DataProvider('reconnectTargets')]
    public function test_reconnect_during_model_creation_cannot_leave_an_unaudited_admin(bool $modelConnection): void
    {
        $action = $this->provisioner();
        Event::listen('eloquent.creating: '.User::class, static function (User $user) use ($modelConnection): void {
            $connection = $modelConnection ? $user->getConnection() : DB::connection();
            $connection->disconnect();
            $connection->reconnect();
        });
        Event::listen('eloquent.creating: '.AuditLog::class, static function (AuditLog $audit): never {
            throw new RuntimeException('Synthetic audit sink failure after reconnect.');
        });

        try {
            $action->handle('synthetic.admin');
        } catch (InitialAdminProvisioningFailure $exception) {
            $this->assertDatabaseCount('users', 0);
            $this->assertDatabaseCount('audit_logs', 0);
            $this->assertFalse($exception->mayHaveCommitted);

            return;
        }

        $this->fail('A model callback must not move bootstrap writes outside the owned transaction.');
    }

    /** @return array<string, array{bool}> */
    public static function reconnectTargets(): array
    {
        return ['default connection' => [false], 'model connection' => [true]];
    }

    #[DataProvider('vetoedWrites')]
    public function test_cancelled_user_or_audit_write_cannot_provision_an_unaudited_admin(string $model): void
    {
        $action = $this->provisioner();
        $event = $model === 'user' ? 'eloquent.saving: '.User::class : 'eloquent.creating: '.AuditLog::class;
        Event::listen($event, static fn (mixed $record): bool => false);
        try {
            $action->handle('synthetic.admin');
        } catch (InitialAdminProvisioningFailure $exception) {
            $this->assertFalse($exception->mayHaveCommitted);
            $this->assertDatabaseCount('users', 0);
            $this->assertDatabaseCount('audit_logs', 0);

            return;
        }

        $this->fail('Cancelled persistence must not provision an Admin without its audit.');
    }

    /** @return array<string, array{string}> */
    public static function vetoedWrites(): array
    {
        return ['user' => ['user'], 'audit' => ['audit']];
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
