<?php

namespace App\Console\Commands;

use App\Actions\RecoverAdmin;
use App\PasswordChangeFailure;
use App\ProvisioningTerminal;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class RecoverAdminCommand extends Command
{
    protected $signature = 'balai:recover-admin {username}';

    protected $description = 'Recover an active Admin after written offline authorization';

    public function handle(RecoverAdmin $recovery, ProvisioningTerminal $terminal): int
    {
        $committed = false;
        try {
            if (! $this->input->isInteractive() || ! $terminal->isInteractive()) {
                $this->error('Pemulihan memerlukan terminal input dan output interaktif.');

                return self::FAILURE;
            }

            $this->line('Target: '.$this->laravel->environment().' / '.DB::connection()->getDatabaseName());
            if (! $this->confirm('Pulihkan Admin ini pada target ini?', false)) {
                $this->info('Pemulihan dibatalkan.');

                return self::FAILURE;
            }

            $reference = $this->ask('Rujukan persetujuan tertulis offline (ID dokumen, bukan nama atau password)');
            if (! $this->confirm('Persetujuan tertulis Pimpinan Balai untuk Admin dan target ini sudah diperiksa?', false)) {
                return self::FAILURE;
            }
            $credentials = $recovery->handle($this->argument('username'), $reference, true);
            $committed = true;
            $terminal->present($credentials);
            $this->info('Admin dipulihkan. Ganti password sementara saat login pertama.');

            return self::SUCCESS;
        } catch (ValidationException) {
            $this->error('Username tidak valid.');
        } catch (DomainException) {
            $this->error('Pemulihan ditolak: periksa Admin aktif dan rujukan otorisasi.');
        } catch (Throwable $exception) {
            $mayHaveCommitted = $committed || ($exception instanceof PasswordChangeFailure && $exception->mayHaveCommitted);
            $this->error($mayHaveCommitted
                ? 'Akun mungkin sudah tersimpan; penyerahan credential belum selesai. Gunakan prosedur pemulihan resmi.'
                : 'Pemulihan gagal; credential tidak diserahkan.');
        }

        return self::FAILURE;
    }
}
