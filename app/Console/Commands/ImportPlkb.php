<?php

namespace App\Console\Commands;

use App\PlkbImporter;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class ImportPlkb extends Command
{
    protected $signature = 'balai:import-plkb {jenis : plkb atau penugasan} {path : CSV UTF-8 sesuai template} {--commit : Simpan setelah seluruh berkas valid}';

    protected $description = 'Impor identitas atau penugasan PLKB; default dry-run tanpa perubahan tersimpan.';

    public function handle(PlkbImporter $importer): int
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
