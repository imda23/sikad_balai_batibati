<?php

namespace App\Console\Commands;

use App\Actions\ProvisionInitialAdmin;
use App\InitialAdminProvisioningFailure;
use App\ProvisioningTerminal;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProvisionInitialAdminCommand extends Command
{
    protected $signature = 'balai:provision-admin {username}';

    protected $description = 'Provision the initial Admin using a secure interactive terminal';

    public function handle(ProvisionInitialAdmin $provisioner, ProvisioningTerminal $terminal): int
    {
        $committed = false;
        try {
            if (! $this->input->isInteractive() || ! $terminal->isInteractive()) {
                $this->error('Provisioning memerlukan terminal input dan output interaktif.');

                return self::FAILURE;
            }

            $this->line('Target: '.$this->laravel->environment().' / '.DB::connection()->getDatabaseName());
            if (! $this->confirm('Buat Admin awal pada target ini?', false)) {
                $this->info('Provisioning dibatalkan.');

                return self::FAILURE;
            }

            $credentials = $provisioner->handle($this->argument('username'));
            $committed = true;
            $terminal->present($credentials);
            $this->info('Admin awal dibuat. Ganti password sementara saat login pertama.');

            return self::SUCCESS;
        } catch (ValidationException) {
            $this->error('Username tidak valid atau sudah digunakan.');
        } catch (DomainException) {
            $this->error('Provisioning ditolak: Admin awal sudah ada atau proses lain sedang berjalan.');
        } catch (Throwable $exception) {
            $mayHaveCommitted = $committed || ($exception instanceof InitialAdminProvisioningFailure && $exception->mayHaveCommitted);
            $this->error($mayHaveCommitted
                ? 'Akun mungkin sudah tersimpan; penyerahan credential belum selesai. Gunakan prosedur pemulihan resmi.'
                : 'Provisioning gagal; credential tidak diserahkan.');
        }

        return self::FAILURE;
    }
}
