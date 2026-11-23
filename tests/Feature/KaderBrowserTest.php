<?php

namespace Tests\Feature;

use App\Models\Kader;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class KaderBrowserTest extends TestCase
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
        $chrome = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
        if (getenv('SIKAD_BROWSER_CHECK') !== '1' || ! is_file($chrome)) {
            $this->markTestSkipped('Opt-in local Chrome visual check: SIKAD_BROWSER_CHECK=1.');
        }
        $user = User::factory()->create(['username' => 'f4.browser', 'password' => 'browser synthetic passphrase', 'status_aktif' => true, 'wajib_ganti_password' => false]);
        $kader = Kader::factory()->create(['nama_lengkap' => 'Kader Browser Sintetis']);
        $connection = config('database.connections.mysql');
        $port = '18020';
        $url = 'http://127.0.0.1:'.$port;
        $environment = ['APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_URL' => $url, 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'db_sikad_balai_testing', 'DB_HOST' => (string) $connection['host'], 'DB_PORT' => (string) $connection['port'], 'DB_USERNAME' => (string) $connection['username'], 'DB_PASSWORD' => (string) $connection['password'], 'DB_URL' => '', 'SESSION_DRIVER' => 'file', 'CACHE_STORE' => 'array', 'KADER_PANEL_ENABLED' => 'false'];
        $server = new Process([PHP_BINARY, 'artisan', 'serve', '--env=testing', '--host=127.0.0.1', '--port='.$port, '--no-reload', '--no-interaction'], base_path(), $environment, null, 150);
        $browser = new Process(['node', base_path('tests/Fixtures/kader_browser.mjs'), $chrome, $url, (string) $kader->id, sys_get_temp_dir().'/sikad-f4-browser'], base_path(), ['SIKAD_BROWSER_USERNAME' => $user->username, 'SIKAD_BROWSER_PASSWORD' => 'browser synthetic passphrase'], null, 130);
        try {
            $server->start();
            $this->assertTrue($server->waitUntil(fn (string $type, string $output): bool => str_contains($output, 'Server running')), $server->getOutput().$server->getErrorOutput());
            $browser->run();
            $this->assertSame(0, $browser->getExitCode(), $browser->getOutput().$browser->getErrorOutput());
            $result = json_decode(trim($browser->getOutput()), true, flags: JSON_THROW_ON_ERROR);
            $this->assertFalse($result['desktop']['overflow']);
            $this->assertFalse($result['mobile']['overflow']);
            $this->assertCount(5, $result['focus']);
            $this->assertFileExists(sys_get_temp_dir().'/sikad-f4-browser-desktop.png');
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
