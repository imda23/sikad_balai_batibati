<?php

namespace App\Console\Commands;

use App\KaderImporter;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class ImportKader extends Command
{
    protected $signature = 'balai:import-kader {jenis : kader atau penugasan} {path : CSV UTF-8 sesuai template} {--commit : Simpan setelah seluruh berkas valid}';

    protected $description = 'Impor identitas Kader atau penugasan Wilayah; default dry-run tanpa perubahan tersimpan.';

    public function handle(KaderImporter $importer): int
    {
        try {
            $result = $importer->import($this->argument('jenis'), $this->argument('path'), (bool) $this->option('commit'));
            $this->info(($this->option('commit') ? 'Commit' : 'Dry-run').': '.$result['rows'].' baris valid, '.$result['changed'].' perubahan.');

            return self::SUCCESS;
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->error($message);
                }
            }
            $this->error('Seluruh berkas dibatalkan; tidak ada perubahan tersimpan.');

            return self::FAILURE;
        } catch (\Throwable) {
            $this->error('Impor gagal; seluruh berkas dibatalkan. Periksa konfigurasi dan audit tanpa membagikan data pribadi.');

            return self::FAILURE;
        }
    }
}
