<?php

namespace Tests\Feature;

use App\Models\KeanggotaanPoktan;
use App\Models\KelompokKegiatan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class AdminRegisterBrowserTest extends TestCase
{
    use DatabaseTruncation;

    protected function beforeTruncatingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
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

    public function test_local_chrome_desktop_mobile_keyboard_and_labels(): void
    {
        $browserBinary = getenv('SIKAD_BROWSER_BINARY') ?: 'C:/Program Files/Google/Chrome/Application/chrome.exe';
        if (getenv('SIKAD_BROWSER_CHECK') !== '1' || ! is_file($browserBinary)) {
            $this->markTestSkipped('Opt-in local browser visual check: SIKAD_BROWSER_CHECK=1.');
        }
        $isFirefox = strtolower(pathinfo($browserBinary, PATHINFO_FILENAME)) === 'firefox';
        $fixture = $isFirefox ? 'firefox_register_browser.mjs' : 'admin_register_browser.mjs';
        $screenshotPrefix = sys_get_temp_dir().($isFirefox ? '/sikad-f6-firefox' : '/sikad-f6-browser');
        $user = User::factory()->create(['username' => 'f5.browser', 'password' => 'browser synthetic passphrase', 'status_aktif' => true, 'wajib_ganti_password' => false]);
        $group = KelompokKegiatan::factory()->create(['nama_kelompok' => 'Kelompok Browser Sintetis', 'jenis_kelompok' => 'BKB']);
        KeanggotaanPoktan::factory()->create(['kelompok_kegiatan_id' => $group->id]);
        $credentials = ['SIKAD_BROWSER_USERNAME' => $user->username, 'SIKAD_BROWSER_PASSWORD' => 'browser synthetic passphrase'];
        if ($isFirefox) {
            $kader = User::factory()->forKader()->create([
                'username' => 'firefox.kader', 'password' => $credentials['SIKAD_BROWSER_PASSWORD'], 'status_aktif' => true, 'wajib_ganti_password' => false,
            ]);
            $credentials['SIKAD_BROWSER_KADER_USERNAME'] = $kader->username;
        }
        $connection = config('database.connections.mysql');
        $environment = ['APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_URL' => 'http://127.0.0.1:8021', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'db_sikad_balai_testing', 'DB_HOST' => (string) $connection['host'], 'DB_PORT' => (string) $connection['port'], 'DB_USERNAME' => (string) $connection['username'], 'DB_PASSWORD' => (string) $connection['password'], 'DB_URL' => '', 'SESSION_DRIVER' => 'file', 'CACHE_STORE' => 'array', 'KADER_PANEL_ENABLED' => $isFirefox ? 'true' : 'false', 'BALAI_KECAMATAN_KODE' => $group->desaKelurahan->kecamatan_kode];
        $server = new Process([PHP_BINARY, '-S', '127.0.0.1:8021', base_path('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')], public_path(), $environment, null, 260);
        $browser = new Process(['node', base_path('tests/Fixtures/'.$fixture), $browserBinary, 'http://127.0.0.1:8021', (string) $group->id, $screenshotPrefix], base_path(), $credentials, null, 240);
        try {
            $server->start();
            $this->assertTrue($server->waitUntil(fn (string $type, string $output): bool => str_contains($output, 'Development Server')), $server->getOutput().$server->getErrorOutput());
            $browser->run();
            $this->assertSame(0, $browser->getExitCode(), $browser->getOutput().$browser->getErrorOutput().$server->getErrorOutput());
            $result = json_decode(trim($browser->getOutput()), true, flags: JSON_THROW_ON_ERROR);
            $this->assertFalse($result['desktop']['overflow']);
            $this->assertFalse($result['mobile']['overflow']);
            $this->assertCount(5, $result['focus']);
            $this->assertFileExists($screenshotPrefix.'-desktop.png');
            if ($isFirefox) {
                $this->assertFalse($result['kader']['overflow']);
                $this->assertTrue($result['kader']['masked']);
            }
        } finally {
            if ($browser->isRunning()) {
                $browser->stop(1);
            }
            if ($server->isRunning()) {
                $server->stop(1);
            }
        }
    }
}
