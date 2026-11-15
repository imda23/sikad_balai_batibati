<?php

namespace App;

use App\Models\PenugasanPlkb;
use App\Models\Plkb;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlkbImporter
{
    /** @return list<string> */
    public static function headers(string $kind): array
    {
        return match ($kind) {
            'plkb' => array_keys(PlkbService::rules()),
            'penugasan' => ['nik_plkb', 'desa_kode', 'tanggal_mulai', 'tanggal_berakhir', 'alasan_berakhir'],
            default => throw ValidationException::withMessages(['jenis' => 'Jenis harus plkb atau penugasan.']),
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
        $service = app(PlkbService::class);
        if ($kind === 'plkb') {
            if (! in_array($data['status_aktif'], ['0', '1'], true)) {
                throw ValidationException::withMessages(['status_aktif' => 'Boolean harus 1 atau 0.']);
            }
            $existing = Plkb::on($connection)->where('nik', $data['nik'])->lockForUpdate()->first();
            $before = $existing?->getRawOriginal();
            $saved = $service->save($data + ['alasan' => 'impor data awal'], $existing?->id, $connection);

            return $before === null || $saved->wasChanged();
        }
        $plkb = Plkb::on($connection)->where('nik', $data['nik_plkb'])->lockForUpdate()->first();
        if ($plkb === null) {
            throw ValidationException::withMessages(['nik_plkb' => 'Identitas belum terdaftar.']);
        }
        $existing = PenugasanPlkb::on($connection)->where('plkb_id', $plkb->id)->where('desa_kelurahan_kode', $data['desa_kode'])->where('tanggal_mulai', $data['tanggal_mulai'])->whereNull('dibatalkan_at')->lockForUpdate()->first();
        if ($existing !== null) {
            if (($existing->tanggal_berakhir?->toDateString()) !== CoreIdentifierValidator::normalizeOptionalText($data['tanggal_berakhir']) || $existing->alasan_berakhir !== CoreIdentifierValidator::normalizeOptionalText($data['alasan_berakhir'])) {
                throw ValidationException::withMessages(['record' => 'Riwayat berbeda; gunakan alur administratif.']);
            }

            return false;
        }
        $service->assign(['plkb_id' => $plkb->id, 'desa_kelurahan_kode' => $data['desa_kode'], 'tanggal_mulai' => $data['tanggal_mulai'], 'tanggal_berakhir' => $data['tanggal_berakhir'], 'alasan_berakhir' => $data['alasan_berakhir'], 'alasan' => 'impor data awal'], $connection);

        return true;
    }
}
