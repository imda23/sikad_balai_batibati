<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** @return array<string, array<string, string>> */
    private function checks(): array
    {
        $nik = "CHAR_LENGTH(nik) = 16 AND NOT REGEXP_LIKE(CONVERT(nik USING utf8mb4), '[^0-9]', 'c')";

        return [
            'kader' => ['kader_nik_format_check' => $nik],
            'plkb' => [
                'plkb_nik_format_check' => $nik,
                'plkb_nip_nonblank_check' => "nip IS NULL OR REGEXP_LIKE(nip, '[^[:space:]]')",
            ],
            'kelompok_kegiatan' => ['kelompok_kode_nonblank_check' => "REGEXP_LIKE(kode_kelompok, '[^[:space:]]')"],
            'users' => ['users_username_format_check' => "CHAR_LENGTH(username) BETWEEN 3 AND 30 AND NOT REGEXP_LIKE(CONVERT(username USING utf8mb4), '[^a-z0-9._-]', 'c')"],
        ];
    }

    public function up(): void
    {
        foreach ($this->checks() as $table => $checks) {
            foreach ($checks as $condition) {
                if (DB::table($table)->whereRaw('NOT ('.$condition.')')->exists()) {
                    throw new RuntimeException('Identifier constraints require separately reviewed data correction before migration.');
                }
            }
        }

        foreach ($this->checks() as $table => $checks) {
            $clauses = [];
            foreach ($checks as $name => $condition) {
                $clauses[] = 'ADD CONSTRAINT '.$name.' CHECK ('.$condition.')';
            }
            DB::statement('ALTER TABLE '.$table.' '.implode(', ', $clauses));
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->checks()) as $table => $checks) {
            $clauses = array_map(fn (string $name): string => 'DROP CHECK '.$name, array_keys($checks));
            DB::statement('ALTER TABLE '.$table.' '.implode(', ', $clauses));
        }
    }
};
