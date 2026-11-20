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
    public function apply(array $rows, bool $dryRun = false, bool $prune = false): array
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
            app(LocalAreaTransaction::class)->run(function (string $connection) use ($batches, $levels, $prune): void {
                foreach ($levels as [$table, $parent]) {
                    foreach (array_chunk($batches[$table], 500) as $chunk) {
                        DB::connection($connection)->table($table)->upsert($chunk, ['kode'], $parent === null ? ['nama'] : ['nama', $parent]);
                    }
                }
                if ($prune) {
                    foreach (array_reverse($batches, true) as $table => $records) {
                        $query = DB::connection($connection)->table($table);
                        (clone $query)->whereNotIn('kode', array_column($records, 'kode'))->delete();
                        if ($query->count() !== count($records)) {
                            throw ValidationException::withMessages(['file' => 'Jumlah referensi setelah pembersihan tidak sesuai.']);
                        }
                    }
                }
                $subject = Provinsi::on($connection)->findOrFail($batches['provinsi'][0]['kode']);
                app(AuditService::class)->record($subject, 'wilayah.imported', null, ['jumlah' => array_map(count(...), $batches)], 'Impor referensi nasional melalui prosedur teknis.', systemActor: 'system:reference-import');
            });
        }

        return array_map(count(...), $batches);
    }

    /** @return array<string, int> */
    public function importFile(string $path, bool $dryRun = false, bool $prune = false): array
    {
        $sql = is_file($path) && is_readable($path) ? file_get_contents($path) : false;
        if ($sql === false || ! hash_equals(self::CHECKSUM, hash('sha256', $sql))) {
            throw ValidationException::withMessages(['file' => 'Berkas tidak cocok dengan checksum snapshot yang disetujui.']);
        }
        $operational = array_values(array_filter($this->parse($sql), static fn (array $row): bool => in_array($row['kode'], ['63', '63.01', '63.01.05'], true)
            || str_starts_with($row['kode'], '63.01.05.')));
        if ($this->apply($operational, true) !== ['provinsi' => 1, 'kabupaten_kota' => 1, 'kecamatan' => 1, 'desa_kelurahan' => 14]) {
            throw ValidationException::withMessages(['file' => 'Sampel kecamatan/desa operasional tidak cocok.']);
        }

        return $this->apply($operational, $dryRun, $prune);
    }
}
