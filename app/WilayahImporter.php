<?php

namespace App;

use App\Models\Provinsi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class WilayahImporter
{
    public const SNAPSHOT = 'c2eff0881e3c75b8822f8c84ea9d23affc11aadb';

    public const CHECKSUM = 'c4c3396d9380d4edee072af1d9dff83573b574d7cd00a6562cf82e200e954031';

    /** @return list<array{kode: string, nama: string}> */
    public function parse(string $sql): array
    {
        preg_match_all("/\\('([^']*)'\\s*,\\s*'((?:[^']|'')*)'\\)/u", $sql, $matches, PREG_SET_ORDER);

        return array_map(static fn (array $match): array => ['kode' => $match[1], 'nama' => str_replace("''", "'", $match[2])], $matches);
    }

    /** @param list<array{kode: string, nama: string}> $rows
     * @return array<string, int>
     */
    public function apply(array $rows, bool $dryRun = false): array
    {
        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'Dataset wilayah kosong.']);
        }
        $levels = [2 => ['provinsi', null, 0], 5 => ['kabupaten_kota', 'provinsi_kode', 2], 8 => ['kecamatan', 'kabupaten_kota_kode', 5], 13 => ['desa_kelurahan', 'kecamatan_kode', 8]];
        $seen = [];
        $batches = array_fill_keys(array_column($levels, 0), []);
        foreach ($rows as $row) {
            Validator::make($row, ['kode' => ['required', 'string', 'regex:/\A[0-9]{2}(?:\.[0-9]{2}(?:\.[0-9]{2}(?:\.[0-9]{4})?)?)?\z/'], 'nama' => ['required', 'string', 'max:150']])->validate();
            if (isset($seen[$row['kode']])) {
                throw ValidationException::withMessages(['file' => 'Kode wilayah duplikat.']);
            }
            $seen[$row['kode']] = true;
        }
        foreach ($rows as $row) {
            [$table, $parent, $length] = $levels[strlen($row['kode'])];
            if ($parent !== null) {
                $row[$parent] = substr($row['kode'], 0, $length);
                if (! isset($seen[$row[$parent]])) {
                    throw ValidationException::withMessages(['file' => 'Induk wilayah tidak ada dalam dataset.']);
                }
            }
            $batches[$table][] = $row;
        }
        if (! $dryRun) {
            app(LocalAreaTransaction::class)->run(function (string $connection) use ($batches, $levels): void {
                foreach ($levels as [$table, $parent]) {
                    foreach (array_chunk($batches[$table], 500) as $chunk) {
                        DB::connection($connection)->table($table)->upsert($chunk, ['kode'], $parent === null ? ['nama'] : ['nama', $parent]);
                    }
                }
                $subject = Provinsi::on($connection)->findOrFail($batches['provinsi'][0]['kode']);
                app(AuditService::class)->record($subject, 'wilayah.imported', null, ['jumlah' => array_map(count(...), $batches)], 'Impor referensi nasional melalui prosedur teknis.', systemActor: 'system:reference-import');
            });
        }

        return array_map(count(...), $batches);
    }

    /** @return array<string, int> */
    public function importFile(string $path, bool $dryRun = false): array
    {
        $sql = is_file($path) && is_readable($path) ? file_get_contents($path) : false;
        if ($sql === false || ! hash_equals(self::CHECKSUM, hash('sha256', $sql))) {
            throw ValidationException::withMessages(['file' => 'Berkas tidak cocok dengan checksum snapshot yang disetujui.']);
        }
        $rows = $this->parse($sql);
        $counts = $this->apply($rows, true);
        if ($counts !== ['provinsi' => 38, 'kabupaten_kota' => 514, 'kecamatan' => 7285, 'desa_kelurahan' => 83762]) {
            throw ValidationException::withMessages(['file' => 'Jumlah referensi tidak cocok dengan snapshot.']);
        }
        $operational = array_filter($rows, static fn (array $row): bool => str_starts_with($row['kode'], config('balai.kecamatan_kode').'.'));
        if (count($operational) !== 14 || ! in_array('63.01.05.2001', array_column($rows, 'kode'), true)) {
            throw ValidationException::withMessages(['file' => 'Sampel kecamatan/desa operasional tidak cocok.']);
        }

        return $dryRun ? $counts : $this->apply($rows);
    }
}
