<?php

use App\Actions\ChangeOwnPassword;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Events\Validated;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

try {
    $root = dirname(__DIR__, 2);
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    if (! $app->environment('testing') || DB::connection()->getDriverName() !== 'mysql'
        || DB::selectOne('SELECT DATABASE() AS name')->name !== 'db_sikad_balai_testing') {
        throw new RuntimeException('Unsafe worker database.');
    }
    $user = User::findOrFail((int) ($argv[1] ?? 0));
    $session = $app['session.store'];
    $session->start();
    $app['request']->setLaravelSession($session);
    if (($argv[2] ?? '') === 'legacy-login') {
        Event::listen(Validated::class, static function (Validated $event): void {
            fwrite(STDOUT, "VALIDATED\n");
            fflush(STDOUT);
            if (trim((string) fgets(STDIN)) !== 'continue') {
                throw new RuntimeException('Login barrier cancelled.');
            }
        });
        fwrite(STDOUT, "READY\n");
        fflush(STDOUT);
        if (trim((string) fgets(STDIN)) !== 'go') {
            throw new RuntimeException('Login start cancelled.');
        }
        $accepted = $app['auth']->guard('web')->attempt(['username' => $user->username, 'password' => getenv('SYNTHETIC_CURRENT_PASSWORD')]);
        $session->save();
        fwrite(STDOUT, json_encode(['status' => $accepted ? 'validated' : 'refused'], JSON_THROW_ON_ERROR)."\n");
        exit($accepted ? 0 : 1);
    }
    $app['auth']->guard('web')->login($user);
    $session->save();
    if (($argv[2] ?? '') === 'hold') {
        $held = false;
        Event::listen('eloquent.retrieved: '.User::class, static function (User $locked) use (&$held): void {
            if ($held || $locked->getConnection()->transactionLevel() === 0) {
                return;
            }
            $held = true;
            fwrite(STDOUT, "LOCKED\n");
            fflush(STDOUT);
            if (trim((string) fgets(STDIN)) !== 'commit') {
                throw new RuntimeException('Worker barrier cancelled.');
            }
        });
    } else {
        Event::listen(TransactionBeginning::class, static function (TransactionBeginning $event): void {
            fwrite(STDOUT, "BEGIN\n");
            fflush(STDOUT);
        });
    }
    fwrite(STDOUT, "READY\n");
    fflush(STDOUT);
    if (trim((string) fgets(STDIN)) !== 'go') {
        throw new RuntimeException('Worker start cancelled.');
    }
    $newPassword = Str::random(40);
    $app->make(ChangeOwnPassword::class)->handle([
        'current_password' => getenv('SYNTHETIC_CURRENT_PASSWORD'),
        'password' => $newPassword, 'password_confirmation' => $newPassword,
    ]);
    fwrite(STDOUT, json_encode(['status' => 'changed'], JSON_THROW_ON_ERROR)."\n");
    exit(0);
} catch (Throwable $exception) {
    fwrite(STDOUT, json_encode(['status' => 'refused', 'reason' => $exception instanceof AuthenticationException ? 'revoked' : 'rejected'], JSON_THROW_ON_ERROR)."\n");
    exit(1);
}
