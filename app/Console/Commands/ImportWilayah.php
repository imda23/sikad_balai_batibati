<?php

namespace App\Console\Commands;

use App\WilayahImporter;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class ImportWilayah extends Command
{
    protected $signature = 'balai:import-wilayah {file : Berkas SQL snapshot yang disetujui} {--dry-run : Validasi tanpa menulis}';

    protected $description = 'Impor referensi nasional tervalidasi tanpa mengeksekusi SQL sumber';

    public function handle(WilayahImporter $importer): int
    {
        try {
            $counts = $importer->importFile($this->argument('file'), (bool) $this->option('dry-run'));
        } catch (ValidationException $exception) {
            $this->error(implode(' ', $exception->validator->errors()->all()));

            return self::FAILURE;
        }
        $this->info(($this->option('dry-run') ? 'Validasi' : 'Impor').' selesai: '.json_encode($counts, JSON_THROW_ON_ERROR));
        $this->line('Snapshot: '.WilayahImporter::SNAPSHOT.'; SHA-256: '.WilayahImporter::CHECKSUM.'; waktu: '.now()->toIso8601String());

        return self::SUCCESS;
    }
}
