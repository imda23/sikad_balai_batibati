<?php

use App\LoginThrottle;
use App\LoginThrottleFailure;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

try {
    require dirname(__DIR__, 2).'/vendor/autoload.php';
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    if (! $app->environment('testing') || DB::connection()->getDriverName() !== 'mysql'
        || DB::selectOne('SELECT DATABASE() AS name')->name !== 'db_sikad_balai_testing') {
        throw new RuntimeException('Unsafe testing connection.');
    }
    config(['cache.stores.database.connection' => 'mysql', 'cache.stores.database.lock_connection' => 'mysql']);
    $mode = $argv[1];
    $kind = $argv[2];
    $waiting = false;
    Event::listen(QueryExecuted::class, static function (QueryExecuted $event) use ($mode, &$waiting): void {
        if ($mode === 'compete' && ! $waiting && str_contains($event->sql, 'cache_locks')) {
            $waiting = true;
            fwrite(STDOUT, "WAITING\n");
            fflush(STDOUT);
        }
    });
    fwrite(STDOUT, "READY\n");
    fflush(STDOUT);
    if (trim((string) fgets(STDIN)) !== 'go') {
        throw new RuntimeException('Cancelled.');
    }
    $name = $kind === 'identity' || $mode === 'hold' ? 'synthetic_user' : 'another_user';
    $ip = $kind === 'ip' || $mode === 'hold' ? '192.0.2.10' : '192.0.2.11';
    $app->make(LoginThrottle::class)->handle($name, $ip, static function () use ($mode): never {
        fwrite(STDOUT, "INSIDE\n");
        fflush(STDOUT);
        if ($mode === 'hold' && trim((string) fgets(STDIN)) !== 'release') {
            throw new RuntimeException('Cancelled barrier.');
        }
        throw ValidationException::withMessages(['data.username' => 'Login gagal.']);
    });
    fwrite(STDOUT, "UNEXPECTED\n");
    exit(2);
} catch (ValidationException) {
    fwrite(STDOUT, "FAILED_CREDENTIAL\n");
    exit(0);
} catch (LoginThrottleFailure) {
    fwrite(STDOUT, "BLOCKED\n");
    exit(0);
} catch (Throwable) {
    fwrite(STDOUT, "WORKER_ERROR\n");
    exit(3);
}
