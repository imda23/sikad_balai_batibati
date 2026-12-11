<?php

namespace Tests\Feature;

use App\AuditFailure;
use App\AuditService;
use App\Filament\Admin\Pages\AkunKader;
use App\KaderAccounts;
use App\Models\DesaKelurahan;
use App\Models\Kader;
use App\Models\KeanggotaanTpk;
use App\Models\PenugasanKaderWilayah;
use App\Models\R1Pus;
use App\Models\TimTpk;
use App\Models\User;
use App\SessionOnlyGuard;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class KaderAccountsTest extends TestCase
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
        $this->assertSame('db_sikad_balai_testing', DB::connection()->getDatabaseName());
    }

    public function test_create_reset_and_status_changes_are_audited_without_password(): void
    {
        config(['balai.kader_panel_enabled' => true]);
        $this->actingAs(User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]));
        $kader = Kader::factory()->create();
        $accounts = app(KaderAccounts::class);

        $temporary = $accounts->create($kader->id, '  Kader.Sintetis  ');
        $account = $kader->user()->firstOrFail();
        $this->assertSame('kader.sintetis', $account->username);
        $this->assertTrue($account->wajib_ganti_password);
        $this->assertTrue(Hash::check($temporary, $account->password));

        $replacement = $accounts->reset($account->id, 'Permintaan reset sintetis');
        $this->assertTrue(Hash::check($replacement, $account->fresh()->password));
        $this->assertFalse(Hash::check($temporary, $account->fresh()->password));

        $accounts->rename($account->id, 'kader.baru', 'Koreksi sintetis');
        $accounts->setActive($account->id, false, 'Nonaktif sintetis');
        $this->assertFalse($account->fresh()->status_aktif);
        $this->assertNotNull($account->fresh()->session_version);
        $accounts->setActive($account->id, true, 'Aktif kembali sintetis');
        $this->assertTrue($account->fresh()->status_aktif);
        $this->assertSame('kader.baru', $account->fresh()->username);
        $this->assertDatabaseCount('audit_logs', 5);
        $audit = json_encode(DB::table('audit_logs')->get());
        $this->assertStringNotContainsString($temporary, $audit);
        $this->assertStringNotContainsString($replacement, $audit);
        $this->assertStringNotContainsString($account->fresh()->password, $audit);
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

    public function test_provisioning_discloses_only_the_success_effect_and_flag_blocks_page(): void
    {
        $admin = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $kader = Kader::factory()->create();
        $this->actingAs($admin, 'web')->withSession([
            'auth_activity_web' => now()->getTimestamp(),
            'password_hash_web' => auth()->guard('web')->hashPasswordForCookie($admin->password),
        ]);
        config(['balai.kader_panel_enabled' => false]);
        $this->get('/admin/akun-kader')->assertForbidden();

        config(['balai.kader_panel_enabled' => true]);
        $this->get('/admin/akun-kader')->assertOk()->assertSee('Buat akun Kader');
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $component = Livewire::test(AkunKader::class)
            ->callAction('createKaderAccount', ['kader_id' => $kader->id, 'username' => ' KADER.UI '])
            ->assertHasNoActionErrors()->assertDispatched('kader-password-issued');
        $effect = collect($component->effects['dispatches'])->firstWhere('name', 'kader-password-issued');
        $this->assertSame('kader.ui', $effect['params']['username'] ?? null);
        $temporary = $effect['params']['password'];
        $this->assertTrue(Hash::check($temporary, $kader->user()->firstOrFail()->password));
        $this->assertStringNotContainsString($temporary, json_encode($component->snapshot));
        $component->assertDontSee($temporary)->call('$refresh')->assertNotDispatched('kader-password-issued')->assertDontSee($temporary);
        $this->get('/admin/akun-kader')->assertOk()->assertDontSee($temporary);

        $second = Kader::factory()->create(['desa_kelurahan_domisili_kode' => $kader->desa_kelurahan_domisili_kode]);
        Livewire::test(AkunKader::class)->callAction('createKaderAccount', ['kader_id' => $second->id, 'username' => 'KADER.UI'])
            ->assertHasActionErrors(['username'])->assertNotDispatched('kader-password-issued');
        $this->assertFalse($second->user()->exists());
    }

    public function test_failed_audit_rolls_back_reset(): void
    {
        config(['balai.kader_panel_enabled' => true]);
        $this->actingAs(User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]));
        $account = User::factory()->forKader()->create(['wajib_ganti_password' => false]);
        $this->mock(AuditService::class)->shouldReceive('record')->once()->andThrow(new AuditFailure);

        try {
            app(KaderAccounts::class)->reset($account->id, 'Reset sintetis');
            $this->fail('Reset harus gagal jika audit gagal.');
        } catch (AuditFailure) {
            $this->assertSame($account->password, $account->fresh()->password);
            $this->assertFalse($account->fresh()->wajib_ganti_password);
            $this->assertDatabaseCount('audit_logs', 0);
        }
    }

    public function test_disable_and_reactivate_do_not_restore_a_stale_session(): void
    {
        $account = User::factory()->forKader()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $admin = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $credentials = [
            'auth_activity_web' => now()->getTimestamp(),
            'password_hash_web' => auth()->guard('web')->hashPasswordForCookie($account->password),
        ];
        $this->actingAs($account, 'web')->withSession($credentials);
        $this->get('/kader')->assertOk();

        $this->actingAs($admin, 'web');
        $accounts = app(KaderAccounts::class);
        $accounts->setActive($account->id, false, 'Nonaktif sintetis');
        $accounts->setActive($account->id, true, 'Aktif sintetis');

        $this->actingAs($account->fresh(), 'web')->withSession($credentials);
        $this->getJson('/kader/profil-saya')->assertUnauthorized();
        $this->actingAs($account->fresh(), 'web')->withSession($credentials + [
            SessionOnlyGuard::VERSION_KEY => $account->fresh()->session_version,
        ]);
        $this->get('/kader/profil-saya')->assertOk();
    }

    public function test_browser_admin_password_dialog_and_kader_mobile_profile(): void
    {
        $chrome = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
        if (getenv('SIKAD_K08_BROWSER_CHECK') !== '1' || ! is_file($chrome)) {
            $this->markTestSkipped('Opt-in local Chrome check: SIKAD_K08_BROWSER_CHECK=1.');
        }
        $password = 'browser synthetic passphrase';
        $admin = User::factory()->create(['username' => 'k08.admin', 'password' => $password, 'status_aktif' => true, 'wajib_ganti_password' => false]);
        $kader = User::factory()->forKader()->create(['username' => 'k08.kader', 'password' => $password, 'status_aktif' => true, 'wajib_ganti_password' => false]);
        $otherKader = User::factory()->forKader()->create(['username' => 'k08.for-reset', 'status_aktif' => true, 'wajib_ganti_password' => false]);
        $village = DesaKelurahan::factory()->create(['nama' => 'Desa TPK Browser']);
        PenugasanKaderWilayah::factory()->create([
            'kader_id' => $kader->kader_id, 'jenis_penugasan' => 'PPKBD', 'desa_kelurahan_kode' => $village->kode,
            'rw_id' => null, 'tanggal_mulai' => today()->subDay(), 'tanggal_berakhir' => null,
        ]);
        $pendingReport = R1Pus::factory()->create([
            'desa_kelurahan_kode' => $village->kode,
            'periode' => today()->startOfMonth()->subMonth()->toDateString(),
        ]);
        $newVillage = DesaKelurahan::factory()->create(['nama' => 'Desa Pembentukan Browser', 'kecamatan_kode' => $village->kecamatan_kode]);
        $otherVillage = DesaKelurahan::factory()->create(['nama' => 'Desa TPK Akun Lain', 'kecamatan_kode' => $village->kecamatan_kode]);
        $otherTeam = TimTpk::query()->forceCreate(['desa_kelurahan_kode' => $otherVillage->kode, 'tanggal_mulai' => '2025-01-01']);
        $team = TimTpk::query()->forceCreate(['desa_kelurahan_kode' => $village->kode, 'tanggal_mulai' => '2025-01-01']);
        KeanggotaanTpk::query()->forceCreate([
            'tim_tpk_id' => $otherTeam->id, 'kader_id' => $otherKader->kader_id,
            'peran' => 'kb', 'tanggal_mulai' => '2025-01-01',
        ]);
        KeanggotaanTpk::query()->forceCreate([
            'tim_tpk_id' => $team->id, 'kader_id' => $kader->kader_id, 'peran' => 'pkk', 'tanggal_mulai' => '2025-01-01',
        ]);
        $connection = config('database.connections.mysql');
        $listener = stream_socket_server('tcp://127.0.0.1:0');
        $this->assertNotFalse($listener);
        $address = stream_socket_get_name($listener, false);
        fclose($listener);
        $this->assertIsString($address);
        $port = substr(strrchr($address, ':'), 1);
        $url = 'http://'.$address;
        $server = new Process([PHP_BINARY, 'artisan', 'serve', '--env=testing', '--host=127.0.0.1', '--port='.$port, '--tries=1', '--no-reload', '--no-interaction'], base_path(), [
            'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_URL' => $url,
            'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'db_sikad_balai_testing', 'DB_HOST' => (string) $connection['host'],
            'DB_PORT' => (string) $connection['port'], 'DB_USERNAME' => (string) $connection['username'],
            'DB_PASSWORD' => (string) $connection['password'], 'DB_URL' => '', 'SESSION_DRIVER' => 'file',
            'CACHE_STORE' => 'database', 'KADER_PANEL_ENABLED' => 'true', 'BALAI_KECAMATAN_KODE' => $village->kecamatan_kode,
            'AUDIT_HMAC_KEY' => 'base64:'.base64_encode(str_repeat('s', 32)), 'AUDIT_HMAC_KEY_VERSION' => 'synthetic-v1',
        ], null, 420);
        $browser = new Process(['node', base_path('tests/Fixtures/kader_browser.mjs'), $chrome, $url, 'k08'], base_path(), [
            'SIKAD_BROWSER_USERNAME' => $admin->username, 'SIKAD_BROWSER_PASSWORD' => $password,
            'SIKAD_BROWSER_KADER_USERNAME' => $kader->username,
            'SIKAD_BROWSER_R1_VILLAGE' => $village->kode, 'SIKAD_BROWSER_R1_PERIOD' => today()->format('Y-m'),
            'SIKAD_BROWSER_R1_ADMIN_PERIOD' => substr($pendingReport->periode, 0, 7),
        ], null, 360);

        try {
            $server->start();
            $deadline = microtime(true) + 45;
            do {
                $socket = @stream_socket_client('tcp://'.$address, $error, $message, 0.25);
                if ($socket !== false) {
                    fclose($socket);
                    break;
                }
                usleep(100_000);
            } while ($server->isRunning() && microtime(true) < $deadline);
            $this->assertNotFalse($socket, 'Browser test server did not accept a connection. '.$server->getOutput().$server->getErrorOutput());
            $browser->run();
            $this->assertTrue(Hash::check($password, $kader->fresh()->password), 'The login fixture must retain its original password.');
            $this->assertSame(0, $browser->getExitCode(), $browser->getOutput().$browser->getErrorOutput());
            $this->assertStringContainsString('"focused":true', $browser->getOutput());
            $this->assertNull($pendingReport->fresh()->catatan_koreksi);
            $this->assertDatabaseHas('tim_tpk', ['desa_kelurahan_kode' => $newVillage->kode, 'tanggal_mulai' => '2025-01-01']);
        } finally {
            $browser->stop(1);
            $server->stop(1);
        }
    }
}
