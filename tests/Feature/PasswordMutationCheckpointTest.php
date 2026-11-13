<?php

namespace Tests\Feature;

use App\Actions\ChangeOwnPassword;
use App\Models\AuditLog;
use App\Models\User;
use App\PasswordChangeFailure;
use App\PasswordSession;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use LogicException;
use Mockery;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PasswordMutationCheckpointTest extends TestCase
{
    use DatabaseTruncation;

    protected function setUp(): void
    {
        $previous = $_SERVER['KADER_PANEL_ENABLED'] ?? null;
        $_SERVER['KADER_PANEL_ENABLED'] = 'true';
        parent::setUp();
        $this->beforeApplicationDestroyed(static function () use ($previous): void {
            if ($previous === null) {
                unset($_SERVER['KADER_PANEL_ENABLED']);
            } else {
                $_SERVER['KADER_PANEL_ENABLED'] = $previous;
            }
        });
    }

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

    #[DataProvider('invalidInputs')]
    public function test_invalid_password_input_is_rejected_without_mutation(string $role, string $kind, string $field): void
    {
        [$account, $oldPassword] = $this->signIn($role);
        $state = $this->state($account);
        $input = $this->input($oldPassword);
        match ($kind) {
            'missing old' => $input['current_password'] = '',
            'wrong old' => $input['current_password'] = Str::random(40),
            'short new' => $input['password'] = $input['password_confirmation'] = Str::random(11),
            'mismatch' => $input['password_confirmation'] = Str::random(40),
            'non string' => $input['password'] = $input['password_confirmation'] = [],
        };

        try {
            $this->action()->handle($input);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
            $this->assertUnchanged($state);

            return;
        }

        $this->fail('The password action did not reject invalid input.');
    }

    /** @return array<string, array{string, string, string}> */
    public static function invalidInputs(): array
    {
        $cases = [];
        foreach (['admin', 'kader'] as $role) {
            foreach (['missing old' => 'current_password', 'wrong old' => 'current_password', 'short new' => 'password', 'mismatch' => 'password', 'non string' => 'password'] as $kind => $field) {
                $cases[$role.' '.$kind] = [$role, $kind, $field];
            }
        }

        return $cases;
    }

    #[DataProvider('roles')]
    public function test_forced_change_cannot_reuse_the_temporary_password(string $role): void
    {
        [$account, $password] = $this->signIn($role, true);
        $state = $this->state($account);

        try {
            $this->action()->handle(['current_password' => $password, 'password' => $password, 'password_confirmation' => $password]);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('password', $exception->errors());
            $this->assertUnchanged($state);

            return;
        }

        $this->fail('Forced change did not reject reuse of the temporary password.');
    }

    #[DataProvider('roles')]
    public function test_forged_target_and_account_fields_are_rejected(string $role): void
    {
        [$account, $oldPassword] = $this->signIn($role);
        $other = User::factory()->create();
        $otherHash = $other->password;
        $state = $this->state($account);
        $input = $this->input($oldPassword) + ['user_id' => $other->id, 'role' => 'admin', 'wajib_ganti_password' => false];

        try {
            $this->action()->handle($input);
        } catch (ValidationException) {
            $this->assertUnchanged($state);
            $this->assertTrue(hash_equals($otherHash, $other->fresh()->password));

            return;
        }

        $this->fail('Client-supplied target or protected account fields were not rejected.');
    }

    #[DataProvider('deniedActors')]
    public function test_ineligible_actor_cannot_change_password(string $scenario): void
    {
        $role = str_contains($scenario, 'kader') ? 'kader' : 'admin';
        [$account, $oldPassword] = $this->signIn($role);
        $state = $this->state($account);
        if ($scenario === 'guest') {
            $this->app['auth']->guard('web')->logoutCurrentDevice();
        } elseif ($scenario === 'disabled kader') {
            config(['balai.kader_panel_enabled' => false]);
        } elseif ($scenario === 'dirty id') {
            $account->id += 100000;
        } else {
            DB::table('users')->where('id', $account->id)->update(['status_aktif' => false]);
        }

        try {
            $this->action()->handle($this->input($oldPassword));
        } catch (AuthorizationException) {
            $this->assertUnchanged($state);

            return;
        }

        $this->fail('Password mutation did not enforce the current actor boundary.');
    }

    /** @return array<string, array{string}> */
    public static function deniedActors(): array
    {
        return [
            'guest' => ['guest'], 'inactive admin' => ['inactive admin'], 'inactive kader' => ['inactive kader'],
            'disabled kader' => ['disabled kader'], 'dirty id' => ['dirty id'],
        ];
    }

    #[DataProvider('roles')]
    public function test_audit_failure_rolls_back_password_and_preserves_the_current_session(string $role): void
    {
        [$account, $oldPassword] = $this->signIn($role, true);
        $state = $this->state($account);
        $canary = bin2hex(random_bytes(20));
        $sawAuditFailure = false;
        Event::listen('eloquent.creating: '.AuditLog::class, static function (AuditLog $audit) use ($canary, &$sawAuditFailure): never {
            $sawAuditFailure = true;
            throw new RuntimeException($canary);
        });

        try {
            $this->action()->handle($this->input($oldPassword));
        } catch (RuntimeException $exception) {
            $this->assertTrue($sawAuditFailure, 'The injected audit failure must actually be reached.');
            $this->assertFalse(str_contains($exception->getMessage(), $canary));
            $this->assertTrue($exception->getPrevious() === null);
            $this->assertUnchanged($state);

            return;
        }

        $this->fail('Password change did not attempt the required atomic audit or report its failure.');
    }

    #[DataProvider('transactionKinds')]
    public function test_password_change_refuses_outer_transactions(string $kind): void
    {
        [$account, $oldPassword] = $this->signIn('admin');
        $state = $this->state($account);
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $kind === 'laravel' ? $connection->beginTransaction() : $pdo->beginTransaction();
        try {
            try {
                $this->action()->handle($this->input($oldPassword));
            } catch (LogicException) {
                $this->assertUnchanged($state);

                return;
            }

            $this->fail('A nested password transaction was not refused.');
        } finally {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            } elseif ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }

    /** @return array<string, array{string}> */
    public static function transactionKinds(): array
    {
        return ['Laravel' => ['laravel'], 'PDO' => ['pdo']];
    }

    #[DataProvider('roles')]
    public function test_success_changes_password_and_rotates_the_current_session_with_safe_audit(string $role): void
    {
        [$account, $oldPassword] = $this->signIn($role, true);
        $state = $this->state($account);
        $input = $this->input($oldPassword);
        $input['password'] = $input['password_confirmation'] = str_repeat(chr(random_int(97, 122)), 12);
        $sawAudit = false;
        config(['database.connections.password_reader' => config('database.connections.mysql')]);
        $reader = DB::connection('password_reader');
        Event::listen('eloquent.creating: '.AuditLog::class, function (AuditLog $audit) use ($state, $reader, &$sawAudit): void {
            $sawAudit = true;
            $this->assertTrue($audit->getConnection()->getPdo()->inTransaction());
            $this->assertTrue(hash_equals($state['hash'], $reader->table('users')->where('id', $state['id'])->value('password')));
            $this->assertTrue(hash_equals($state['session_id'], $this->app['session.store']->getId()));
        });

        try {
            $this->action()->handle($input);
        } finally {
            DB::purge('password_reader');
        }

        $this->assertTrue($sawAudit, 'Password mutation must execute its synchronous audit.');
        $fresh = $account->fresh();
        $this->assertTrue(Hash::check($input['password'], $fresh->password));
        $this->assertFalse($fresh->wajib_ganti_password);
        $this->assertSame($account->username, $fresh->username);
        $this->assertSame($role, $fresh->role);
        $this->assertFalse(hash_equals($state['session_id'], $this->app['session.store']->getId()));
        $this->assertDatabaseCount('audit_logs', 1);
        $audit = DB::table('audit_logs')->first();
        $this->assertSame('account.password_changed', $audit->aksi);
        $this->assertSame($account->id, (int) $audit->user_id);
        $serializedAudit = json_encode($audit, JSON_THROW_ON_ERROR);
        foreach ([$oldPassword, $input['password'], $fresh->password, $state['stamp'], $state['session_id']] as $secret) {
            $this->assertFalse(str_contains($serializedAudit, $secret));
        }
    }

    public function test_user_row_is_locked_before_password_update_on_two_mysql_connections(): void
    {
        [$account, $oldPassword] = $this->signIn('admin');
        config(['database.connections.password_probe' => config('database.connections.mysql')]);
        $probe = DB::connection('password_probe')->getPdo();
        $probe->exec('SET SESSION innodb_lock_wait_timeout = 1');
        $observed = false;
        Event::listen('eloquent.updating: '.User::class, static function (User $user) use ($probe, &$observed): void {
            try {
                $statement = $probe->prepare('UPDATE users SET name = name WHERE id = ?');
                $statement->execute([$user->id]);
            } catch (PDOException $exception) {
                if ((int) ($exception->errorInfo[1] ?? 0) !== 1205) {
                    throw new RuntimeException('Synthetic lock probe failed.');
                }
                $observed = true;
            }
        });
        try {
            $this->action()->handle($this->input($oldPassword));
            $this->assertTrue($observed, 'A second MySQL connection must observe the held User lock before the update.');
        } finally {
            DB::purge('password_probe');
        }
    }

    public function test_database_session_fixture_logs_in_without_mutating_password_or_audit(): void
    {
        [$account, $password] = $this->signIn('admin');

        $this->assertSame($account->id, $this->app['auth']->guard('web')->id());
        $this->assertTrue(Hash::check($password, $account->fresh()->password));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_password_hash_preserves_characters_beyond_the_first_seventy_two_bytes(): void
    {
        [$account, $oldPassword] = $this->signIn('admin');
        $prefix = Str::random(72);
        $password = $prefix.Str::random(24);
        $different = $prefix.Str::random(24);

        $this->action()->handle(['current_password' => $oldPassword, 'password' => $password, 'password_confirmation' => $password]);

        $hash = $account->fresh()->password;
        $this->assertTrue(Hash::check($password, $hash));
        $this->assertFalse(Hash::check($different, $hash));
    }

    #[DataProvider('roles')]
    public function test_database_sessions_keep_only_the_rotated_actor_and_leave_other_accounts_active(string $role): void
    {
        [$account, $oldPassword] = $this->signIn($role);
        $originalId = $this->app['session.store']->getId();
        $snapshot = $this->snapshot($this->requestUsingSession($originalId, '/'.$role)->assertOk());
        $otherDevice = $this->storeDeviceSession($account);
        $unrelated = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $unrelatedDevice = $this->storeDeviceSession($unrelated);

        $this->action()->handle($this->input($oldPassword));

        $newId = $this->app['session.store']->getId();
        $this->assertFalse(hash_equals($originalId, $newId));
        $this->assertFalse(DB::table('sessions')->where('id', $otherDevice)->exists());
        $this->requestUsingSession($newId, '/'.$role)->assertOk();
        $this->requestUsingSession($originalId, '/'.$role)->assertUnauthorized();
        $this->requestUsingSession($otherDevice, '/'.$role)->assertUnauthorized();
        $this->requestUsingSession($unrelatedDevice, '/admin')->assertOk();
        $this->useSessionCookie($otherDevice);
        $this->postJson(Livewire::getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot, 'updates' => [], 'calls' => [['method' => '$refresh', 'params' => []]],
        ]]], ['X-Livewire' => 'true'])->assertUnauthorized();
    }

    public function test_failed_physical_cleanup_still_revokes_old_devices_and_keeps_the_actor(): void
    {
        [$account, $oldPassword] = $this->signIn('admin');
        $originalId = $this->app['session.store']->getId();
        $otherDevice = $this->storeDeviceSession($account);
        $sessions = Mockery::mock(PasswordSession::class, [$this->app['request'], $this->app['auth']])->makePartial();
        $sessions->shouldReceive('removeOtherSessions')->once()->andThrow(new RuntimeException('Synthetic session cleanup failure.'));
        $this->app->instance(PasswordSession::class, $sessions);

        $this->action()->handle($this->input($oldPassword));

        $newId = $this->app['session.store']->getId();
        $this->assertFalse(hash_equals($originalId, $newId));
        $this->assertTrue(DB::table('sessions')->where('id', $otherDevice)->exists());
        $this->requestUsingSession($otherDevice, '/admin')->assertUnauthorized();
        $this->requestUsingSession($newId, '/admin')->assertOk();
    }

    #[DataProvider('sessionFailures')]
    public function test_session_failure_after_commit_requires_new_login_without_claiming_rollback(string $kind): void
    {
        [$account, $oldPassword] = $this->signIn('admin');
        $input = $this->input($oldPassword);
        $store = $this->app['session.store'];
        $originalHandler = $store->getHandler();
        $handler = Mockery::mock($originalHandler);
        $canary = bin2hex(random_bytes(20));
        $reached = false;
        $method = $kind === 'destroy throws' ? 'destroy' : 'write';
        $handler->shouldReceive($method)->andReturnUsing(static function (...$arguments) use ($kind, $canary, &$reached): bool {
            $reached = true;
            if ($kind !== 'write false') {
                throw new RuntimeException($canary);
            }

            return false;
        });
        $store->setHandler($handler);
        try {
            try {
                $this->action()->handle($input);
            } catch (PasswordChangeFailure $exception) {
                $this->assertTrue($reached);
                $this->assertTrue($exception->mayHaveCommitted);
                $this->assertTrue($exception->getPrevious() === null);
                $this->assertFalse(str_contains($exception->getMessage(), $canary));
                $this->assertTrue(Hash::check($input['password'], $account->fresh()->password));
                $this->assertDatabaseCount('audit_logs', 1);
                $this->assertGuest('web');

                return;
            }

            $this->fail('A failed post-commit session handoff must not be treated as success.');
        } finally {
            $store->setHandler($originalHandler);
        }
    }

    /** @return array<string, array{string}> */
    public static function sessionFailures(): array
    {
        return ['destroy throws' => ['destroy throws'], 'write throws' => ['write throws'], 'write false' => ['write false']];
    }

    public function test_after_commit_exception_is_sanitized_and_revokes_the_actor(): void
    {
        [$account, $oldPassword] = $this->signIn('admin');
        $input = $this->input($oldPassword);
        $canary = bin2hex(random_bytes(20));
        Event::listen('eloquent.created: '.AuditLog::class, static function (AuditLog $audit) use ($canary): void {
            $audit->getConnection()->afterCommit(static function () use ($canary): never {
                throw new RuntimeException($canary);
            });
        });

        try {
            $this->action()->handle($input);
        } catch (PasswordChangeFailure $exception) {
            $this->assertTrue($exception->mayHaveCommitted);
            $this->assertTrue($exception->getPrevious() === null);
            $this->assertFalse(str_contains($exception->getMessage(), $canary));
            $this->assertTrue(Hash::check($input['password'], $account->fresh()->password));
            $this->assertDatabaseCount('audit_logs', 1);
            $this->assertGuest('web');

            return;
        }

        $this->fail('An exception after commit must require a new login.');
    }

    public function test_old_id_is_revoked_even_when_its_physical_destroy_returns_false(): void
    {
        [$account, $oldPassword] = $this->signIn('admin');
        $store = $this->app['session.store'];
        $originalId = $store->getId();
        $originalHandler = $store->getHandler();
        $handler = Mockery::mock($originalHandler);
        $handler->shouldReceive('destroy')->andReturn(false);
        $sessions = Mockery::mock(PasswordSession::class, [$this->app['request'], $this->app['auth']])->makePartial();
        $sessions->shouldReceive('removeOtherSessions')->once()->andThrow(new RuntimeException('Synthetic physical cleanup failure.'));
        $this->app->instance(PasswordSession::class, $sessions);
        $store->setHandler($handler);
        try {
            $this->action()->handle($this->input($oldPassword));
            $newId = $store->getId();
            $this->assertFalse(hash_equals($originalId, $newId));
            $this->assertTrue(DB::table('sessions')->where('id', $originalId)->exists());
        } finally {
            $store->setHandler($originalHandler);
        }
        $this->requestUsingSession($originalId, '/admin')->assertUnauthorized();
        $this->requestUsingSession($newId, '/admin')->assertOk();
    }

    #[DataProvider('reconnectTargets')]
    public function test_reconnect_during_update_cannot_leave_an_unaudited_password(bool $modelConnection): void
    {
        [$account, $oldPassword] = $this->signIn('admin', true);
        $state = $this->state($account);
        $reached = false;
        Event::listen('eloquent.updating: '.User::class, static function (User $user) use ($modelConnection, &$reached): void {
            $reached = true;
            $connection = $modelConnection ? $user->getConnection() : DB::connection();
            $connection->disconnect();
            $connection->reconnect();
        });
        Event::listen('eloquent.creating: '.AuditLog::class, static function (AuditLog $audit): never {
            throw new RuntimeException('Synthetic audit failure after reconnect.');
        });
        try {
            $this->action()->handle($this->input($oldPassword));
        } catch (PasswordChangeFailure $exception) {
            $this->assertTrue($reached);
            $this->assertFalse($exception->mayHaveCommitted);
            $this->assertUnchanged($state);

            return;
        }

        $this->fail('Reconnect must not detach password and audit from their transaction.');
    }

    /** @return array<string, array{bool}> */
    public static function reconnectTargets(): array
    {
        return ['default connection' => [false], 'model connection' => [true]];
    }

    public function test_a_legacy_bcrypt_account_can_change_to_a_full_argon2id_password(): void
    {
        [$account, $oldPassword] = $this->signIn('admin');
        $legacy = Hash::driver('bcrypt')->make($oldPassword);
        DB::table('users')->where('id', $account->id)->update(['password' => $legacy]);
        $account->refresh();
        $this->app['auth']->guard('web')->login($account);
        $this->app['session.store']->save();
        $input = $this->input($oldPassword);

        $this->action()->handle($input);

        $this->assertTrue(Hash::check($input['password'], $account->fresh()->password));
        $this->assertSame('argon2id', Hash::info($account->fresh()->password)['algoName']);
    }

    public function test_encrypted_database_session_remains_usable_after_password_rotation(): void
    {
        config(['session.encrypt' => true]);
        [$account, $oldPassword] = $this->signIn('admin');
        $input = $this->input($oldPassword);

        $this->action()->handle($input);

        $this->assertTrue(Hash::check($input['password'], $account->fresh()->password));
        $this->requestUsingSession($this->app['session.store']->getId(), '/admin')->assertOk();
    }

    #[DataProvider('vetoedWrites')]
    public function test_a_vetoed_model_write_aborts_password_and_audit_atomically(string $model): void
    {
        [$account, $oldPassword] = $this->signIn('admin', true);
        $state = $this->state($account);
        $event = $model === 'user' ? 'eloquent.saving: '.User::class : 'eloquent.creating: '.AuditLog::class;
        Event::listen($event, static fn (mixed $record): bool => false);
        try {
            $this->action()->handle($this->input($oldPassword));
        } catch (PasswordChangeFailure $exception) {
            $this->assertFalse($exception->mayHaveCommitted);
            $this->assertUnchanged($state);

            return;
        }

        $this->fail('A cancelled model write must not be reported as a committed password change.');
    }

    /** @return array<string, array{string}> */
    public static function vetoedWrites(): array
    {
        return ['user' => ['user'], 'audit' => ['audit']];
    }

    #[DataProvider('standaloneProtectedFields')]
    public function test_each_protected_account_field_is_rejected_on_its_own(string $role, string $field): void
    {
        [$account, $oldPassword] = $this->signIn($role);
        $state = $this->state($account);
        $value = match ($field) {
            'user_id' => User::factory()->create()->id,
            'role' => 'admin', 'wajib_ganti_password' => false, 'name' => 'Nama Sintetis Ditolak',
        };
        try {
            $this->action()->handle($this->input($oldPassword) + [$field => $value]);
        } catch (ValidationException) {
            $this->assertUnchanged($state);

            return;
        }

        $this->fail('A protected account field must be rejected independently of other fields.');
    }

    /** @return array<string, array{string, string}> */
    public static function standaloneProtectedFields(): array
    {
        $cases = [];
        foreach (['admin', 'kader'] as $role) {
            foreach (['user_id', 'role', 'wajib_ganti_password', 'name'] as $field) {
                $cases[$role.' '.$field] = [$role, $field];
            }
        }

        return $cases;
    }

    public function test_a_paused_legacy_login_cannot_restore_the_previous_password(): void
    {
        [$account, $oldPassword] = $this->signIn('admin');
        DB::table('users')->where('id', $account->id)->update(['password' => Hash::driver('bcrypt')->make($oldPassword)]);
        $account->refresh();
        $this->app['auth']->guard('web')->login($account);
        $this->app['session.store']->save();
        $connection = config('database.connections.mysql');
        $input = new InputStream;
        $worker = new Process([PHP_BINARY, base_path('tests/Fixtures/password_worker.php'), (string) $account->id, 'legacy-login'], base_path(), [
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'DB_CONNECTION' => 'mysql',
            'DB_HOST' => (string) $connection['host'], 'DB_PORT' => (string) $connection['port'],
            'DB_DATABASE' => 'db_sikad_balai_testing', 'DB_USERNAME' => (string) $connection['username'],
            'DB_PASSWORD' => (string) $connection['password'], 'DB_URL' => '', 'SESSION_DRIVER' => 'database',
            'KADER_PANEL_ENABLED' => 'true', 'ARGON_MEMORY' => '1024', 'ARGON_TIME' => '1', 'ARGON_THREADS' => '1',
            'SYNTHETIC_CURRENT_PASSWORD' => $oldPassword,
        ], $input, 40);
        try {
            $worker->start();
            $this->assertTrue($worker->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "READY\n")));
            $input->write("go\n");
            $this->assertTrue($worker->waitUntil(static fn (string $type, string $buffer): bool => str_contains($buffer, "VALIDATED\n")));
            $passwordInput = $this->input($oldPassword);
            $this->action()->handle($passwordInput);
            $newId = $this->app['session.store']->getId();
            $this->assertTrue(Hash::check($passwordInput['password'], $account->fresh()->password));
            $input->write("continue\n");
            $input->close();
            $worker->wait();
            $this->assertSame(0, $worker->getExitCode());
            $this->assertSame('', $worker->getErrorOutput());
            $this->assertTrue(Hash::check($passwordInput['password'], $account->fresh()->password));
            $this->assertFalse(Hash::check($oldPassword, $account->fresh()->password));
            $this->assertDatabaseCount('audit_logs', 1);
            $staleId = DB::table('sessions')->where('user_id', $account->id)->where('id', '!=', $newId)->value('id');
            $this->assertTrue(is_string($staleId));
            $this->requestUsingSession($staleId, '/admin')->assertUnauthorized();
            $this->requestUsingSession($newId, '/admin')->assertOk();
        } finally {
            $input->close();
            if ($worker->isRunning()) {
                $worker->stop(1);
            }
        }
    }

    private function storeDeviceSession(User $account): string
    {
        $guard = $this->app['auth']->guard('web');
        $originalUser = $guard->user();
        $guard->setUser($account);
        try {
            $store = new Store('balai_test_device', new DatabaseSessionHandler(DB::connection(), 'sessions', 120, $this->app), serialization: 'json');
            $store->start();
            $store->put(['auth_activity_web' => now()->getTimestamp(), $guard->getName() => $account->id, 'password_hash_web' => $guard->hashPasswordForCookie($account->password)]);
            $store->save();
            $this->assertTrue(DB::table('sessions')->where('id', $store->getId())->where('user_id', $account->id)->exists());

            return $store->getId();
        } finally {
            $guard->setUser($originalUser);
        }
    }

    private function useSessionCookie(string $sessionId): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetInstance('auth.driver');
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->withCredentials();
        $this->withCookie(config('session.cookie'), $sessionId);
    }

    private function requestUsingSession(string $sessionId, string $path): TestResponse
    {
        $this->useSessionCookie($sessionId);

        return $this->getJson($path);
    }

    private function snapshot(TestResponse $response): string
    {
        preg_match_all('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertNotEmpty($matches[1]);

        foreach ($matches[1] as $encoded) {
            $snapshot = html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $state = json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR);
            if (str_ends_with(preg_replace('/[^a-z0-9]/', '', strtolower($state['memo']['name'])), 'dashboard')) {
                return $snapshot;
            }
        }

        $this->fail('The dashboard root snapshot was not found.');
    }

    /** @return array<string, array{string}> */
    public static function roles(): array
    {
        return ['admin' => ['admin'], 'kader' => ['kader']];
    }

    /** @return array{User, string} */
    private function signIn(string $role, bool $forced = false): array
    {
        config(['session.driver' => 'database', 'balai.kader_panel_enabled' => true]);
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->app['auth']->forgetGuards();
        $password = Str::random(40);
        $factory = User::factory();
        if ($role === 'kader') {
            $factory = $factory->forKader();
        }
        $account = $factory->create(['status_aktif' => true, 'wajib_ganti_password' => $forced, 'password' => Hash::make($password)]);
        $session = $this->app['session.store'];
        $session->start();
        $this->app['request']->setLaravelSession($session);
        $this->app['auth']->guard('web')->login($account);
        $session->save();
        $this->assertTrue(DB::table('sessions')->where('id', $session->getId())->where('user_id', $account->id)->exists());

        return [$account, $password];
    }

    /** @return array{current_password: string, password: string, password_confirmation: string} */
    private function input(string $oldPassword): array
    {
        $newPassword = Str::random(40);

        return ['current_password' => $oldPassword, 'password' => $newPassword, 'password_confirmation' => $newPassword];
    }

    /** @return array{id: int, hash: string, forced: bool, session_id: string, stamp: string} */
    private function state(User $account): array
    {
        return [
            'id' => $account->id, 'hash' => $account->password, 'forced' => $account->wajib_ganti_password,
            'session_id' => $this->app['session.store']->getId(), 'stamp' => $this->app['session.store']->get('password_hash_web'),
        ];
    }

    /** @param array{id: int, hash: string, forced: bool, session_id: string, stamp: string} $state */
    private function assertUnchanged(array $state): void
    {
        $account = User::query()->findOrFail($state['id']);
        $this->assertTrue(hash_equals($state['hash'], $account->password));
        $this->assertSame($state['forced'], $account->wajib_ganti_password);
        $this->assertTrue(hash_equals($state['session_id'], $this->app['session.store']->getId()));
        $this->assertTrue(hash_equals($state['stamp'], $this->app['session.store']->get('password_hash_web')));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    private function action(): ChangeOwnPassword
    {
        return $this->app->make(ChangeOwnPassword::class);
    }
}
