<?php

namespace App;

use App\Models\Kader;
use App\Models\KelompokKegiatan;
use App\Models\Plkb;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use InvalidArgumentException;

final class CoreIdentifierValidator
{
    /** @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function user(array $input, ?User $record = null): array
    {
        $data = self::merged($input, $record, ['kader_id' => null]);
        $data['username'] = Username::normalize($data['username'] ?? null);
        $data['kader_id'] = self::normalizeOptionalText($data['kader_id']);

        $validated = Validator::make($data, [
            'username' => [...Username::rules(), self::unique('users', 'username', $record)],
            'role' => ['bail', 'required', 'string', Rule::in(['admin', 'kader'])],
            'kader_id' => ['bail', 'nullable', Rule::requiredIf(($data['role'] ?? null) === 'kader'),
                'prohibited_if:role,admin', 'integer', Rule::exists('kader', 'id'), self::unique('users', 'kader_id', $record)],
        ])->validate();

        return self::result($validated, $input, $record);
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function plkb(array $input, ?Plkb $record = null): array
    {
        $data = self::merged($input, $record, ['nip' => null]);
        $data['nip'] = self::normalizeOptionalText($data['nip']);

        $validated = Validator::make($data, [
            'nik' => ['bail', 'required', 'string', 'regex:/\A[0-9]{16}\z/', self::unique('plkb', 'nik', $record)],
            'nip' => ['bail', 'nullable', 'string', 'max:30', self::unique('plkb', 'nip', $record)],
        ])->validate();

        return self::result($validated, $input, $record);
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function kader(array $input, ?Kader $record = null): array
    {
        $data = self::merged($input, $record);
        $validated = Validator::make($data, [
            'nik' => ['bail', 'required', 'string', 'regex:/\A[0-9]{16}\z/', self::unique('kader', 'nik', $record)],
            'provinsi_domisili_kode' => ['bail', 'required', 'string', Rule::exists('provinsi', 'kode')],
            'kabupaten_kota_domisili_kode' => ['bail', 'required', 'string', Rule::exists('kabupaten_kota', 'kode')
                ->where('provinsi_kode', self::stringParent($data, 'provinsi_domisili_kode'))],
            'kecamatan_domisili_kode' => ['bail', 'required', 'string', Rule::exists('kecamatan', 'kode')
                ->where('kabupaten_kota_kode', self::stringParent($data, 'kabupaten_kota_domisili_kode'))],
            'desa_kelurahan_domisili_kode' => ['bail', 'required', 'string', Rule::exists('desa_kelurahan', 'kode')
                ->where('kecamatan_kode', self::stringParent($data, 'kecamatan_domisili_kode'))],
        ])->validate();

        return self::result($validated, $input, $record);
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public static function group(array $input, ?KelompokKegiatan $record = null): array
    {
        $data = self::merged($input, $record, ['rw_id' => null, 'rt_id' => null]);
        $data['kode_kelompok'] = self::normalizeOptionalText($data['kode_kelompok'] ?? null);
        $data['rw_id'] = self::normalizeOptionalText($data['rw_id']);
        $data['rt_id'] = self::normalizeOptionalText($data['rt_id']);
        $rwId = $data['rw_id'];
        $validated = Validator::make($data, [
            'kode_kelompok' => ['bail', 'required', 'string', 'max:100', self::unique('kelompok_kegiatan', 'kode_kelompok', $record)],
            'desa_kelurahan_kode' => ['bail', 'required', 'string', Rule::exists('desa_kelurahan', 'kode')],
            'rw_id' => ['bail', 'nullable', 'required_with:rt_id', 'integer', Rule::exists('rw', 'id')
                ->where('desa_kelurahan_kode', self::stringParent($data, 'desa_kelurahan_kode'))],
            'rt_id' => ['bail', 'nullable', 'integer', Rule::exists('rt', 'id')
                ->where('rw_id', is_int($rwId) || is_string($rwId) ? $rwId : null)],
        ])->validate();

        return self::result($validated, $input, $record);
    }

    public static function normalizeOptionalText(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/\A[\s\p{Z}]*\z/u', $value) === 1) {
            return null;
        }

        return $value;
    }

    /** @param array<string, mixed> $input
     * @param  array<string, mixed>  $defaults
     * @return array<string, mixed>
     */
    private static function merged(array $input, ?Model $record, array $defaults = []): array
    {
        if ($record !== null && ! $record->exists) {
            throw new InvalidArgumentException('Update validation requires a persisted trusted model.');
        }

        return array_replace($defaults, $record?->getAttributes() ?? [], $input);
    }

    /** @param array<string, mixed> $validated
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private static function result(array $validated, array $input, ?Model $record): array
    {
        return $record === null ? $validated : array_intersect_key($validated, $input);
    }

    private static function unique(string $table, string $column, ?Model $record): Unique
    {
        $rule = Rule::unique($table, $column);

        return $record === null ? $rule : $rule->ignore($record);
    }

    /** @param array<string, mixed> $data */
    private static function stringParent(array $data, string $key): ?string
    {
        return is_string($data[$key] ?? null) ? $data[$key] : null;
    }
}
