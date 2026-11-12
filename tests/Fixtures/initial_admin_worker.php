<?php

use App\Actions\ProvisionInitialAdmin;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

try {
    $root = dirname(__DIR__, 2);
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    if (! $app->environment('testing') || DB::connection()->getDriverName() !== 'mysql'
        || DB::selectOne('SELECT DATABASE() AS name')->name !== 'db_sikad_balai_testing') {
        throw new RuntimeException('Unsafe worker database.');
    }

    if (($argv[2] ?? '') === 'hold') {
        Event::listen(TransactionBeginning::class, static function (TransactionBeginning $event): void {
            fwrite(STDOUT, "LOCKED\n");
            fflush(STDOUT);
            if (trim((string) fgets(STDIN)) !== 'commit') {
                throw new RuntimeException('Worker barrier cancelled.');
            }
        });
    }

    fwrite(STDOUT, "READY\n");
    fflush(STDOUT);
    if (trim((string) fgets(STDIN)) !== 'go') {
        throw new RuntimeException('Worker start cancelled.');
    }
    $credentials = $app->make(ProvisionInitialAdmin::class)->handle($argv[1] ?? null);
    fwrite(STDOUT, json_encode(['status' => 'created', 'id' => $credentials->userId], JSON_THROW_ON_ERROR)."\n");
    exit(0);
} catch (Throwable $exception) {
    $reason = $exception instanceof DomainException && $exception->getMessage() === 'Initial Admin provisioning is already running.' ? 'busy' : 'rejected';
    fwrite(STDOUT, json_encode(['status' => 'refused', 'reason' => $reason, 'type' => $exception::class], JSON_THROW_ON_ERROR)."\n");
    exit(1);
}
