<?php

namespace App;

use App\Models\Kader;
use App\Models\PenugasanKaderWilayah;
use App\Models\Rw;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KaderImporter
{
    /** @return list<string> */
    public static function headers(string $kind): array
    {
        return match ($kind) {
            'kader' => array_keys(KaderService::rules()),
            'penugasan' => ['nik_kader', 'jenis_penugasan', 'desa_kode', 'rw_nomor', 'tanggal_mulai', 'tanggal_berakhir', 'alasan_berakhir'],
            default => throw ValidationException::withMessages(['jenis' => 'Jenis harus kader atau penugasan.']),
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
        foreach ($data as $field => $value) {
            $data[$field] = is_string($value) ? trim($value) : $value;
        }
        $service = app(KaderService::class);
        if ($kind === 'kader') {
            $existing = Kader::on($connection)->where('nik', $data['nik'])->lockForUpdate()->first();
            $before = $existing?->getRawOriginal();
            $saved = $service->save($data + ['alasan' => 'impor data awal'], $existing?->id, $connection);

            return $before === null || $saved->wasChanged();
        }
        $kader = Kader::on($connection)->where('nik', $data['nik_kader'])->lockForUpdate()->first();
        if ($kader === null) {
            throw ValidationException::withMessages(['nik_kader' => 'Identitas belum terdaftar.']);
        }
        $rwId = null;
        $rwNumber = CoreIdentifierValidator::normalizeOptionalText($data['rw_nomor']);
        if ($data['jenis_penugasan'] === 'SUB_PPKBD') {
            if (! is_string($rwNumber) || preg_match('/\A[0-9]{1,10}\z/', $rwNumber) !== 1) {
                throw ValidationException::withMessages(['rw_nomor' => 'Nomor RW wajib diisi.']);
            }
            $rw = Rw::on($connection)->where('desa_kelurahan_kode', $data['desa_kode'])->where('nomor_key', ltrim($rwNumber, '0') ?: '0')->first();
            if ($rw === null) {
                throw ValidationException::withMessages(['rw_nomor' => 'RW belum terdaftar.']);
            }
            $rwId = $rw->id;
        } elseif ($rwNumber !== null) {
            throw ValidationException::withMessages(['rw_nomor' => 'PPKBD tidak memakai RW.']);
        }
        $target = ['kader_id' => $kader->id, 'jenis_penugasan' => $data['jenis_penugasan'], 'desa_kelurahan_kode' => $data['jenis_penugasan'] === 'PPKBD' ? $data['desa_kode'] : null, 'rw_id' => $rwId];
        $period = $service->validateAssignment($target + ['tanggal_mulai' => $data['tanggal_mulai'], 'tanggal_berakhir' => $data['tanggal_berakhir'], 'alasan_berakhir' => $data['alasan_berakhir']]);
        $existing = PenugasanKaderWilayah::on($connection)->where($target)->where('tanggal_mulai', $data['tanggal_mulai'])->whereNull('dibatalkan_at')->lockForUpdate()->first();
        if ($existing !== null) {
            if (($existing->tanggal_berakhir?->toDateString()) !== CoreIdentifierValidator::normalizeOptionalText($data['tanggal_berakhir']) || $existing->alasan_berakhir !== CoreIdentifierValidator::normalizeOptionalText($data['alasan_berakhir'])) {
                throw ValidationException::withMessages(['record' => 'Riwayat berbeda; gunakan alur administratif.']);
            }

            return false;
        }
        $service->assign($period + ['alasan' => 'impor data awal'], $connection);

        return true;
    }
}
