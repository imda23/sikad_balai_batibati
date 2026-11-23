<?php

use App\LocalAreaService;
use App\Models\User;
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
    $kind = $argv[2];
    $parent = $argv[3];
    config(['balai.kecamatan_kode' => $argv[4]]);
    $held = false;
    if ($argv[5] === 'hold') {
        DB::listen(static function (QueryExecuted $event) use (&$held, $kind): void {
            $table = $kind === 'rw' ? 'desa_kelurahan' : 'rw';
            if ($held || ! str_contains($event->connectionName, 'local_area_') || ! str_contains($event->sql, '`'.$table.'`') || ! str_contains(strtolower($event->sql), 'for update')) {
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
    $service = app(LocalAreaService::class);
    $number = $argv[5] === 'hold' ? '001' : '01';
    if ($kind === 'rw') {
        $service->saveRw(['desa_kelurahan_kode' => $parent, 'nomor_rw' => $number, 'status_aktif' => true]);
    } else {
        $service->saveRt(['rw_id' => (int) $parent, 'nomor_rt' => $number, 'status_aktif' => true]);
    }
    fwrite(STDOUT, "CREATED\n");
    exit(0);
} catch (ValidationException) {
    fwrite(STDOUT, "DUPLICATE\n");
    exit(2);
} catch (Throwable $exception) {
    fwrite(STDOUT, 'ERROR: '.get_class($exception)."\n");
    exit(1);
}
