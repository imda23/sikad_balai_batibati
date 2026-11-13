<?php

namespace Tests\Feature;

use App\Actions\ChangeOwnPassword;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class PasswordMutationCheckpointTest extends TestCase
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
