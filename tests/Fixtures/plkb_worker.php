<?php

use App\Models\User;
use App\PlkbService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

try {
    $root = dirname(__DIR__, 2);
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    if (! $app->environment('testing') || DB::selectOne('SELECT DATABASE() AS name')->name !== 'db_sikad_balai_testing') {
        throw new RuntimeException('Unsafe worker database.');
    }
    $app['auth']->guard('web')->login(User::findOrFail((int) $argv[1]));
    config(['balai.kecamatan_kode' => $argv[6], 'audit.hmac_key' => 'base64:'.base64_encode(str_repeat('s', 32)), 'audit.key_version' => 'synthetic-v1']);
    $held = false;
    if ($argv[7] === 'hold') {
        DB::listen(static function (QueryExecuted $event) use (&$held): void {
            if ($held || ! str_contains($event->connectionName, 'local_area_') || ! str_contains($event->sql, '`plkb`') || ! str_contains(strtolower($event->sql), 'for update')) {
                return;
            }
            $held = true;
            fwrite(STDOUT, "LOCKED\n");
            fflush(STDOUT);
            if (trim((string) fgets(STDIN)) !== 'commit') {
                throw new RuntimeException('Barrier cancelled.');
            }
        });
    } else {
        Event::listen(TransactionBeginning::class, static function (): void {
            fwrite(STDOUT, "BEGIN\n");
            fflush(STDOUT);
        });
    }
    fwrite(STDOUT, "READY\n");
    fflush(STDOUT);
    if (trim((string) fgets(STDIN)) !== 'go') {
        throw new RuntimeException('Start cancelled.');
    }
    $service = app(PlkbService::class);
    match ($argv[2]) {
        'assign' => $service->assign(['plkb_id' => (int) $argv[3], 'desa_kelurahan_kode' => $argv[5], 'tanggal_mulai' => '2025-01-01', 'alasan' => 'Riwayat sintetis']),
        'cancel' => $service->cancel((int) $argv[4], 'Entri keliru'),
        'deactivate' => $service->save(['status_aktif' => false], (int) $argv[3]),
    };
    fwrite(STDOUT, "SUCCESS\n");
    exit(0);
} catch (ValidationException) {
    fwrite(STDOUT, "REJECTED\n");
    exit(2);
} catch (Throwable $exception) {
    fwrite(STDOUT, 'ERROR: '.get_class($exception)."\n");
    exit(1);
}
