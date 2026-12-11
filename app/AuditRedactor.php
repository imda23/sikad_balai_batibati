<?php

namespace App;

use App\Models\R1Pus;
use SensitiveParameter;

class AuditRedactor
{
    private const PHONES = ['no_telepon', 'no_hp', 'no_hp_ketua'];

    private const ADDRESSES = ['alamat', 'alamat_lengkap_tambahan', 'alamat_sekretariat'];

    private const FIELDS = ['role', 'status_aktif', 'wajib_ganti_password', 'mode', 'username', 'kader_id',
        'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'nip', 'pangkat_golongan', 'jabatan',
        'status_kepegawaian', 'pendidikan_terakhir', 'tanggal_mulai_tugas', 'kode_kelompok', 'nama_kelompok',
        'jenis_kelompok', 'desa_kelurahan_kode', 'rw_id', 'rt_id', 'tanggal_pembentukan', 'nama_ketua',
        'nama_pembina', 'keterangan', 'provinsi_domisili_kode', 'kabupaten_kota_domisili_kode',
        'kecamatan_domisili_kode', 'desa_kelurahan_domisili_kode', 'rw_domisili', 'rt_domisili',
        'periode', 'tim_tpk_id', 'peran', 'plkb_id', 'kelompok_kegiatan_id', 'jenis_penugasan', 'tanggal_mulai', 'tanggal_berakhir', 'dibatalkan_at', 'alasan_berakhir', 'alasan_pembatalan'];

    /** @param array<string, mixed>|null $before
     * @param  array<string, mixed>|null  $after
     * @param  array<string, mixed>  $context
     * @return array{before: ?array<string, mixed>, after: ?array<string, mixed>, reason: ?string}
     */
    public function snapshots(#[SensitiveParameter] ?array $before, #[SensitiveParameter] ?array $after, #[SensitiveParameter] ?string $reason, #[SensitiveParameter] array $context = []): array
    {
        $known = $this->sensitiveValues([$before, $after, $context]);
        $old = $before === null ? null : [];
        $new = $after === null ? null : [];
        foreach (array_unique([...array_keys($before ?? []), ...array_keys($after ?? [])]) as $field) {
            $left = $this->normalize($before[$field] ?? null);
            $right = $this->normalize(array_key_exists($field, $after ?? []) ? $after[$field] : ($after === null ? null : $left));
            if ($field === 'nik' || in_array($field, [...self::PHONES, ...self::ADDRESSES], true)) {
                $changed = $left !== $right;
                if ($old !== null) {
                    $old[$field] = $this->personal($field, $left, $changed);
                }
                if ($new !== null) {
                    $new[$field] = $this->personal($field, $right, $changed);
                }
            } elseif (in_array($field, ['r1_verified', 'r1_returned'], true) || (str_starts_with($field, 'r1_') && array_key_exists(substr($field, 3), R1Pus::FIELDS))) {
                if ($old !== null) {
                    $old[$field] = is_int($left) || is_bool($left) ? $left : null;
                }
                if ($new !== null) {
                    $new[$field] = is_int($right) || is_bool($right) ? $right : null;
                }
            } elseif (in_array($field, self::FIELDS, true)) {
                if ($old !== null) {
                    $old[$field] = $this->dateValue($field, $left) ? $left : $this->scalar($left, $known);
                }
                if ($new !== null) {
                    $new[$field] = $this->dateValue($field, $right) ? $right : $this->scalar($right, $known);
                }
            }
        }

        return ['before' => $old, 'after' => $new, 'reason' => $reason === null ? null : $this->text($reason, $known)];
    }

    private function dateValue(string $field, mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }
        $format = match ($field) {
            'tanggal_lahir', 'tanggal_mulai_tugas', 'tanggal_pembentukan', 'tanggal_mulai', 'tanggal_berakhir', 'periode' => 'Y-m-d',
            'dibatalkan_at' => 'Y-m-d\TH:i:s.u\Z',
            default => null,
        };
        if ($format === null) {
            return false;
        }
        $date = \DateTimeImmutable::createFromFormat('!'.$format, $value);

        return $date !== false && $date->format($format) === $value;
    }

    /** @return array{nilai: ?string, berubah: bool, hmac?: ?string, key_version?: ?string} */
    private function personal(string $field, #[SensitiveParameter] mixed $value, bool $changed): array
    {
        if ($value !== null && ! is_string($value)) {
            throw new AuditFailure;
        }
        $result = ['nilai' => null, 'berubah' => $changed];
        if ($field === 'nik') {
            $result += ['hmac' => null, 'key_version' => null];
            if ($value !== null) {
                if (! preg_match('/^[0-9]{16}$/D', $value)) {
                    throw new AuditFailure;
                }
                $key = $this->key();
                $result['nilai'] = substr($value, 0, 6).'******'.substr($value, -4);
                $result['hmac'] = hash_hmac('sha256', $value, $key);
                $result['key_version'] = config('audit.key_version');
            }
        } elseif ($value !== null) {
            $result['nilai'] = in_array($field, self::PHONES, true) ? $this->phone($value) : '[alamat disamarkan]';
        }

        return $result;
    }

    private function key(): string
    {
        $encoded = config('audit.hmac_key');
        $version = config('audit.key_version');
        $key = is_string($encoded) && str_starts_with($encoded, 'base64:') ? base64_decode(substr($encoded, 7), true) : false;
        $application = config('app.key');
        $appKey = is_string($application) && str_starts_with($application, 'base64:') ? base64_decode(substr($application, 7), true) : $application;
        if (! is_string($key) || strlen($key) !== 32 || ! is_string($version) || ! preg_match('/^[a-zA-Z][a-zA-Z0-9._-]{0,63}$/D', $version) || $key === $appKey) {
            throw new AuditFailure;
        }

        return $key;
    }

    private function normalize(#[SensitiveParameter] mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }
        $normalized = preg_replace('/^\s+|\s+$/u', '', $value);
        if ($normalized === null) {
            throw new AuditFailure;
        }

        return $normalized === '' ? null : $normalized;
    }

    private function phone(#[SensitiveParameter] string $value): string
    {
        $digits = preg_replace('/[^0-9]/', '', $value);

        return strlen($digits) < 4 ? str_repeat('*', max(1, strlen($digits))) : '****'.substr($digits, -4);
    }

    /** @param array<string, string> $known */
    private function scalar(#[SensitiveParameter] mixed $value, array $known): bool|int|float|string|null
    {
        if (is_string($value)) {
            return $this->text($value, $known);
        }
        if (is_scalar($value) || $value === null) {
            return $value;
        }
        throw new AuditFailure;
    }

    /** @return array<string, string> */
    private function sensitiveValues(#[SensitiveParameter] array $values): array
    {
        $known = [];
        foreach ($values as $field => $value) {
            if (is_array($value)) {
                $known += $this->sensitiveValues($value);
            } elseif (is_string($value) && trim($value) !== '' && (in_array($field, ['nik', ...self::PHONES, ...self::ADDRESSES], true) || $this->secret((string) $field))) {
                $known[$value] = '[disamarkan]';
            }
        }
        uksort($known, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return $known;
    }

    private function secret(string $field): bool
    {
        return (bool) preg_match('/password|token|secret|authorization|cookie|session|api.?key|app.?key|hmac.?key/i', $field);
    }

    public function actorSnapshot(string $username): string
    {
        return preg_replace_callback('/(?<![0-9])[0-9]{16}(?![0-9])/', static fn (array $match): string => substr($match[0], 0, 6).'******'.substr($match[0], -4), $username);
    }

    /** @param array<string, string> $known */
    public function text(#[SensitiveParameter] string $text, array $known = []): string
    {
        foreach (['app.key', 'audit.hmac_key'] as $setting) {
            $key = config($setting);
            if (is_string($key) && $key !== '') {
                $known[$key] = '[rahasia disamarkan]';
                if (str_starts_with($key, 'base64:')) {
                    $known[substr($key, 7)] = '[rahasia disamarkan]';
                }
            }
        }
        $text = strtr($text, $known);
        $text = preg_replace('/\b(password|kata sandi|token|secret|authorization|api[_ -]?key|app[_ -]?key|hmac[_ -]?key)\s*[:=]\s*[^;,\r\n]*/i', '$1=[rahasia disamarkan]', $text);
        $text = preg_replace_callback('/(?<![0-9])[0-9]{16}(?![0-9])/', static fn (array $m): string => substr($m[0], 0, 6).'******'.substr($m[0], -4), $text);
        $text = preg_replace_callback('/(?<![0-9*])[+]?[0-9](?:[0-9 ()-]*[0-9]){4,}(?![0-9])/', fn (array $m): string => $this->phone($m[0]), $text);

        return preg_replace('/(?<!\[)\b(alamat|jalan|jl\.|gang|dusun)\s+[^;,\r\n]*/iu', '[alamat disamarkan]', $text);
    }

    /** @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function logContext(#[SensitiveParameter] array $context, array $known = []): array
    {
        $known += $this->sensitiveValues($context);
        $safe = [];
        foreach ($context as $field => $value) {
            if ($this->secret((string) $field)) {
                $safe[$field] = '[rahasia disamarkan]';
            } elseif (is_object($value) || is_resource($value)) {
                $safe[$field] = '[objek disamarkan]';
            } elseif (is_array($value)) {
                $safe[$field] = $this->logContext($value, $known);
            } elseif ($value !== null && in_array($field, ['nik', ...self::PHONES, ...self::ADDRESSES], true)) {
                $safe[$field] = '[data pribadi disamarkan]';
            } else {
                $safe[$field] = is_string($value) ? $this->text($value, $known) : $value;
            }
        }

        return $safe;
    }

    /** @param array<string, mixed> $context */
    public function logMessage(#[SensitiveParameter] string $message, #[SensitiveParameter] array $context): string
    {
        return $this->text($message, $this->sensitiveValues($context));
    }
}
