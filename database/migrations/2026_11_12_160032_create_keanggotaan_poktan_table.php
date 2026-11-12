<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keanggotaan_poktan', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->foreignId('kader_id')->constrained('kader');
            $table->foreignId('kelompok_kegiatan_id')->constrained('kelompok_kegiatan');
            $table->date('tanggal_mulai');
            $table->date('tanggal_berakhir')->nullable();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->text('alasan_pembatalan')->nullable();
            $table->text('alasan_berakhir')->nullable();
            $table->unsignedBigInteger('kader_aktif_key')->nullable()->storedAs('IF(tanggal_berakhir IS NULL AND dibatalkan_at IS NULL, kader_id, NULL)')->unique();
            $table->index(['kader_id', 'tanggal_berakhir'], 'poktan_kader_end_idx');
            $table->index(['kelompok_kegiatan_id', 'tanggal_berakhir'], 'poktan_kelompok_end_idx');
            $table->timestamps();
        });

        DB::statement('ALTER TABLE keanggotaan_poktan ADD CONSTRAINT keanggotaan_poktan_date_order CHECK (tanggal_berakhir IS NULL OR tanggal_berakhir >= tanggal_mulai)');

        DB::statement('ALTER TABLE keanggotaan_poktan ADD CONSTRAINT keanggotaan_poktan_end_reason CHECK (tanggal_berakhir IS NULL OR (alasan_berakhir IS NOT NULL AND CHAR_LENGTH(TRIM(alasan_berakhir)) > 0))');

        DB::statement('ALTER TABLE keanggotaan_poktan ADD CONSTRAINT keanggotaan_poktan_cancel_reason CHECK (dibatalkan_at IS NULL OR (alasan_pembatalan IS NOT NULL AND CHAR_LENGTH(TRIM(alasan_pembatalan)) > 0))');
    }

    public function down(): void
    {
        Schema::dropIfExists('keanggotaan_poktan');
    }
};
