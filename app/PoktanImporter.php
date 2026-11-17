<?php

namespace App;

use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\KelompokKegiatan;
use App\Models\Rt;
use App\Models\Rw;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PoktanImporter
{
    /** @return list<string> */
    public static function headers(string $kind): array
    {
        return match ($kind) {
            'kelompok' => ['kode_kelompok', 'nama_kelompok', 'jenis_kelompok', 'desa_kode', 'nomor_rw', 'nomor_rt', 'alamat_sekretariat', 'tanggal_pembentukan', 'nama_ketua', 'no_hp_ketua', 'status_aktif', 'nama_pembina', 'keterangan'],
            'keanggotaan' => ['nik_kader', 'kode_kelompok', 'tanggal_mulai', 'tanggal_berakhir', 'alasan_berakhir'],
            default => throw ValidationException::withMessages(['jenis' => 'Jenis harus kelompok atau keanggotaan.']),
        };
    }

    /** @return array{rows: int, changed: int} */
    public function import(string $kind, string $path, bool $commit = false): array
    {
        if (! app()->runningInConsole() || auth('web')->user() !== null) {
            throw new AuthorizationException;
        }
        $headers = self::headers($kind);
        if (! is_file($path) || ! is_readable($path)) {
            throw ValidationException::withMessages(['file' => 'Berkas tidak dapat dibaca.']);
        }
        $file = fopen($path, 'rb');
        if ($file === false) {
            throw ValidationException::withMessages(['file' => 'Berkas tidak dapat dibaca.']);
        }
        try {
            $actual = fgetcsv($file, null, ',', '"', '');
            if (is_array($actual)) {
                $actual[0] = preg_replace('/^\xEF\xBB\xBF/', '', $actual[0] ?? '');
            }
            if ($actual !== $headers) {
                throw ValidationException::withMessages(['header' => 'Header CSV tidak sesuai template.']);
            }
            $start = ftell($file);

            return app(LocalAreaTransaction::class)->run(function (string $connection) use ($kind, $file, $headers, $commit, $start): array {
                if ($start === false || fseek($file, $start) !== 0) {
                    throw ValidationException::withMessages(['file' => 'Berkas tidak dapat dibaca ulang.']);
                }
                $rows = 0;
                $changed = 0;
                $errors = [];
                $database = DB::connection($connection);
                $database->beginTransaction();
                while (($values = fgetcsv($file, null, ',', '"', '')) !== false) {
                    $rows++;
                    $line = $rows + 1;
                    $database->beginTransaction();
                    try {
                        if (count($values) !== count($headers) || ! mb_check_encoding(implode('', $values), 'UTF-8')) {
                            throw ValidationException::withMessages(['format' => 'Jumlah kolom atau UTF-8 tidak valid.']);
                        }
                        $data = array_combine($headers, $values);
                        $changed += $this->row($kind, $data, $connection) ? 1 : 0;
                        $database->commit();
                    } catch (ValidationException $exception) {
                        $database->rollBack();
                        $errors['Baris '.$line] = 'Baris '.$line.': periksa '.implode(', ', array_keys($exception->errors())).'.';
                    }
                }
                if ($errors !== []) {
                    throw ValidationException::withMessages($errors);
                }
                if ($commit) {
                    $database->commit();
                } else {
                    $database->rollBack();
                }

                return ['rows' => $rows, 'changed' => $changed];
            });
        } finally {
            fclose($file);
        }
    }

    /** @param array<string, string|null> $data */
    private function row(string $kind, array $data, string $connection): bool
    {
        $data = array_map(fn (mixed $value): mixed => is_string($value) ? trim($value) : $value, $data);
        $service = app(PoktanService::class);
        if ($kind === 'kelompok') {
            if (! in_array($data['status_aktif'], ['0', '1'], true)) {
                throw ValidationException::withMessages(['status_aktif' => 'Boolean harus 1 atau 0.']);
            }
            $data['desa_kelurahan_kode'] = $data['desa_kode'];
            $rw = $this->area(Rw::class, 'desa_kelurahan_kode', $data['desa_kode'], $data['nomor_rw'], $connection, 'nomor_rw');
            $rt = $this->area(Rt::class, 'rw_id', $rw, $data['nomor_rt'], $connection, 'nomor_rt');
            $data['rw_id'] = $rw;
            $data['rt_id'] = $rt;
            unset($data['desa_kode'], $data['nomor_rw'], $data['nomor_rt']);
            $existing = KelompokKegiatan::on($connection)->where('kode_kelompok', $data['kode_kelompok'])->lockForUpdate()->first();
            $saved = $service->save($data + ['alasan' => 'impor data awal'], $data['jenis_kelompok'], $existing?->id, $connection);

            return $existing === null || $saved->wasChanged();
        }
        $kader = Kader::on($connection)->where('nik', $data['nik_kader'])->lockForUpdate()->first();
        $group = KelompokKegiatan::on($connection)->where('kode_kelompok', $data['kode_kelompok'])->lockForUpdate()->first();
        if ($kader === null || $group === null) {
            throw ValidationException::withMessages(['referensi' => 'Kader atau kelompok belum terdaftar.']);
        }
        $period = $service->validateAssignment(['kader_id' => $kader->id, 'kelompok_kegiatan_id' => $group->id, 'tanggal_mulai' => $data['tanggal_mulai'], 'tanggal_berakhir' => $data['tanggal_berakhir'], 'alasan_berakhir' => $data['alasan_berakhir']]);
        $existing = KeanggotaanPoktan::on($connection)->where('kader_id', $kader->id)->where('kelompok_kegiatan_id', $group->id)->where('tanggal_mulai', $data['tanggal_mulai'])->whereNull('dibatalkan_at')->lockForUpdate()->first();
        if ($existing !== null) {
            if ($existing->tanggal_berakhir?->toDateString() !== $period['tanggal_berakhir'] || $existing->alasan_berakhir !== $period['alasan_berakhir']) {
                throw ValidationException::withMessages(['record' => 'Riwayat berbeda; gunakan alur administratif.']);
            }

            return false;
        }
        $service->assign($period + ['alasan' => 'impor data awal'], $connection);

        return true;
    }

    /** @param class-string<Rw>|class-string<Rt> $model */
    private function area(string $model, string $parentField, int|string|null $parent, ?string $number, string $connection, string $field): ?int
    {
        $number = CoreIdentifierValidator::normalizeOptionalText($number);
        if ($number === null) {
            return null;
        }
        if ($parent === null || ! preg_match('/\A[0-9]{1,3}\z/', $number)) {
            throw ValidationException::withMessages([$field => 'Nomor atau induk tidak valid.']);
        }
        $record = $model::on($connection)->where($parentField, $parent)->where('nomor_key', ltrim($number, '0') ?: '0')->first();
        if ($record === null) {
            throw ValidationException::withMessages([$field => 'Wilayah belum terdaftar.']);
        }

        return $record->id;
    }
}
