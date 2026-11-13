<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;
use Throwable;

class PasswordPageTest extends TestCase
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

    #[DataProvider('roles')]
    public function test_password_form_is_available_in_each_panel(string $role): void
    {
        $this->signIn($role, true);

        $this->get('/'.$role.'/ubah-password')->assertOk()->assertSee('wire:submit="save"', false);
    }

    #[DataProvider('modes')]
    public function test_livewire_save_preserves_password_spaces_and_clears_secrets(string $role, bool $forced): void
    {
        [$user, $oldPassword, $snapshot] = $this->signIn($role, $forced);
        $password = ' '.Str::random(10).' ';

        $response = $this->save($snapshot, ['current_password' => $oldPassword, 'password' => $password, 'password_confirmation' => $password])
            ->assertOk()->assertJsonPath('components.0.effects.redirect', url('/'.$role));

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check($password, $fresh->password));
        $this->assertFalse(Hash::check(trim($password), $fresh->password));
        $this->assertFalse($fresh->wajib_ganti_password);
        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertNoSecrets($response, [$oldPassword, $password, $fresh->password]);
        $this->withCookie(config('session.cookie'), $this->app['session.store']->getId());
        $this->get('/'.$role)->assertOk();
    }

    #[DataProvider('roles')]
    public function test_wrong_current_password_keeps_account_and_session_unchanged_without_echoing_input(string $role): void
    {
        [$user, $oldPassword, $snapshot] = $this->signIn($role, false);
        $sessionId = $this->app['session.store']->getId();
        $wrong = Str::random(40);
        $password = Str::random(40);

        $response = $this->save($snapshot, ['current_password' => $wrong, 'password' => $password, 'password_confirmation' => $password])->assertOk();

        $this->assertArrayHasKey('data.current_password', $this->errors($response));
        $this->assertTrue(Hash::check($oldPassword, $user->fresh()->password));
        $this->assertTrue(hash_equals($sessionId, $this->app['session.store']->getId()));
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertNoSecrets($response, [$wrong, $password, $oldPassword]);
    }

    #[DataProvider('roles')]
    public function test_forged_target_role_and_forced_state_cannot_change_either_account(string $role): void
    {
        [$user, $oldPassword, $snapshot] = $this->signIn($role, true);
        $other = User::factory()->create();
        $otherHash = $other->password;
        $password = Str::random(40);

        $response = $this->save($snapshot, [
            'current_password' => $oldPassword, 'password' => $password, 'password_confirmation' => $password,
            'user_id' => $other->id, 'role' => 'admin', 'wajib_ganti_password' => false,
        ])->assertOk();

        $this->assertArrayHasKey('data.input', $this->errors($response));
        $this->assertTrue(Hash::check($oldPassword, $user->fresh()->password));
        $this->assertTrue($user->fresh()->wajib_ganti_password);
        $this->assertTrue(hash_equals($otherHash, $other->fresh()->password));
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertNoSecrets($response, [$oldPassword, $password, $otherHash]);
    }

    #[DataProvider('roles')]
    public function test_forged_save_arguments_are_rejected(string $role): void
    {
        [$user, $oldPassword, $snapshot] = $this->signIn($role, false);
        $password = Str::random(40);

        $response = $this->save($snapshot, ['current_password' => $oldPassword, 'password' => $password, 'password_confirmation' => $password], [100000])->assertOk();

        $this->assertArrayHasKey('data.input', $this->errors($response));
        $this->assertTrue(Hash::check($oldPassword, $user->fresh()->password));
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertNoSecrets($response, [$oldPassword, $password]);
    }

    #[DataProvider('roles')]
    public function test_deactivated_account_cannot_submit_an_old_password_page(string $role): void
    {
        [$user, $oldPassword, $snapshot] = $this->signIn($role, false);
        DB::table('users')->where('id', $user->id)->update(['status_aktif' => false]);
        $password = Str::random(40);

        $response = $this->save($snapshot, ['current_password' => $oldPassword, 'password' => $password, 'password_confirmation' => $password])->assertForbidden();

        $this->assertTrue(Hash::check($oldPassword, $user->fresh()->password));
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertNoSecrets($response, [$oldPassword, $password]);
    }

    #[DataProvider('roles')]
    public function test_audit_failure_does_not_report_success_or_expose_secrets(string $role): void
    {
        [$user, $oldPassword, $snapshot] = $this->signIn($role, true);
        $password = Str::random(40);
        $canary = bin2hex(random_bytes(20));
        $logged = [];
        Event::listen(MessageLogged::class, static function (MessageLogged $event) use (&$logged): void {
            $logged[] = $event->message.' '.json_encode(self::logValue($event->context), JSON_PARTIAL_OUTPUT_ON_ERROR);
        });
        Event::listen('eloquent.creating: '.AuditLog::class, static function (AuditLog $audit) use ($canary): never {
            throw new RuntimeException($canary);
        });

        $response = $this->save($snapshot, ['current_password' => $oldPassword, 'password' => $password, 'password_confirmation' => $password])->assertOk();

        $response->assertJsonMissingPath('components.0.effects.redirect');
        $this->assertTrue(Hash::check($oldPassword, $user->fresh()->password));
        $this->assertTrue($user->fresh()->wajib_ganti_password);
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertNoSecrets($response, [$oldPassword, $password, $canary]);
        foreach ([$oldPassword, $password, $canary, $user->password] as $secret) {
            $this->assertFalse(str_contains(implode(' ', $logged), $secret));
        }
    }

    #[DataProvider('roles')]
    public function test_password_state_is_not_retained_on_a_livewire_update_without_save(string $role): void
    {
        [$user, $oldPassword, $snapshot] = $this->signIn($role, false);
        $password = Str::random(40);
        $response = $this->postJson(Livewire::getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot, 'updates' => ['data.current_password' => $oldPassword, 'data.password' => $password], 'calls' => [],
        ]]], ['X-Livewire' => 'true'])->assertOk();

        $this->assertNoSecrets($response, [$oldPassword, $password]);
        $this->assertTrue(Hash::check($oldPassword, $user->fresh()->password));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_nested_password_payloads_are_not_flashed_by_http_validation_errors(): void
    {
        [$user, $oldPassword] = $this->signIn('admin', false);
        Route::middleware(['web', 'auth:web'])->post('/_test/password-validation', static function (): never {
            throw ValidationException::withMessages(['password' => 'Isian tidak valid.']);
        });
        $password = Str::random(40);

        $this->post('/_test/password-validation', [
            'data' => ['current_password' => $oldPassword, 'password' => $password],
            'components' => [['updates' => ['data.password' => $password]]],
            'password' => $password, 'safe' => 'keep',
        ])->assertRedirect();

        $oldInput = $this->app['session.store']->get('_old_input', []);
        $this->assertSame('keep', $oldInput['safe'] ?? null);
        foreach ([$oldPassword, $password] as $secret) {
            $this->assertFalse(str_contains(json_encode($oldInput, JSON_THROW_ON_ERROR), $secret));
        }
        $this->assertTrue(Hash::check($oldPassword, $user->fresh()->password));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_forced_state_changed_in_database_cannot_be_bypassed_by_an_old_form(): void
    {
        [$user, $oldPassword, $snapshot] = $this->signIn('admin', false);
        DB::table('users')->where('id', $user->id)->update(['wajib_ganti_password' => true]);

        $response = $this->save($snapshot, ['current_password' => $oldPassword, 'password' => $oldPassword, 'password_confirmation' => $oldPassword])->assertOk();

        $this->assertArrayHasKey('data.password', $this->errors($response));
        $this->assertTrue($user->fresh()->wajib_ganti_password);
        $this->assertTrue(Hash::check($oldPassword, $user->fresh()->password));
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertNoSecrets($response, [$oldPassword]);
    }

    private static function logValue(mixed $value): mixed
    {
        if ($value instanceof Throwable) {
            return (string) $value;
        }
        if (is_array($value)) {
            return array_map(self::logValue(...), $value);
        }

        return $value;
    }

    /** @return array<string, array{string}> */
    public static function roles(): array
    {
        return ['admin' => ['admin'], 'kader' => ['kader']];
    }

    /** @return array<string, array{string, bool}> */
    public static function modes(): array
    {
        return ['admin normal' => ['admin', false], 'admin forced' => ['admin', true], 'kader normal' => ['kader', false], 'kader forced' => ['kader', true]];
    }

    /** @return array{User, string, string} */
    private function signIn(string $role, bool $forced): array
    {
        config(['session.driver' => 'database']);
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->app['auth']->forgetGuards();
        $password = ' '.Str::random(38).' ';
        $factory = User::factory();
        if ($role === 'kader') {
            $factory = $factory->forKader();
        }
        $user = $factory->create(['status_aktif' => true, 'wajib_ganti_password' => $forced, 'password' => Hash::make($password)]);
        $session = $this->app['session.store'];
        $session->start();
        $this->app['request']->setLaravelSession($session);
        $this->app['auth']->guard('web')->login($user);
        $session->save();
        $this->withCredentials()->withCookie(config('session.cookie'), $session->getId());
        $response = $this->get('/'.$role.'/ubah-password')->assertOk();
        preg_match_all('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertNotEmpty($matches[1]);

        foreach ($matches[1] as $encoded) {
            $snapshot = html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $state = json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR);
            if (array_key_exists('data', $state['data'])) {
                return [$user, $password, $snapshot];
            }
        }

        $this->fail('The password Page snapshot was not found.');
    }

    /** @param array<string, mixed> $input
     * @param  list<mixed>  $arguments
     */
    private function save(string $snapshot, array $input, array $arguments = []): TestResponse
    {
        $updates = [];
        foreach ($input as $key => $value) {
            $updates['data.'.$key] = $value;
        }

        return $this->postJson(Livewire::getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot, 'updates' => $updates, 'calls' => [['method' => 'save', 'params' => $arguments]],
        ]]], ['X-Livewire' => 'true']);
    }

    /** @return array<string, mixed> */
    private function errors(TestResponse $response): array
    {
        return json_decode($response->json('components.0.snapshot'), true, flags: JSON_THROW_ON_ERROR)['memo']['errors'] ?? [];
    }

    /** @param list<string> $secrets */
    private function assertNoSecrets(TestResponse $response, array $secrets): void
    {
        foreach ($secrets as $secret) {
            $this->assertFalse(str_contains($response->getContent(), $secret));
        }
    }
}
