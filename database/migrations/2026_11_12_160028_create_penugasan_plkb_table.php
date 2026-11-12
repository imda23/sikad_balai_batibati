<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penugasan_plkb', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->foreignId('plkb_id')->constrained('plkb');
            $table->string('desa_kelurahan_kode', 20)->charset('ascii')->collation('ascii_bin');
            $table->foreign('desa_kelurahan_kode')->references('kode')->on('desa_kelurahan');
            $table->date('tanggal_mulai');
            $table->date('tanggal_berakhir')->nullable();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->text('alasan_pembatalan')->nullable();
            $table->text('alasan_berakhir')->nullable();
            $table->unsignedBigInteger('plkb_aktif_key')->nullable()->storedAs('IF(tanggal_berakhir IS NULL AND dibatalkan_at IS NULL, plkb_id, NULL)');
            $table->string('desa_aktif_key', 20)->charset('ascii')->collation('ascii_bin')->nullable()->storedAs('IF(tanggal_berakhir IS NULL AND dibatalkan_at IS NULL, desa_kelurahan_kode, NULL)');
            $table->unique(['plkb_aktif_key', 'desa_aktif_key']);
            $table->index(['plkb_id', 'tanggal_berakhir'], 'plkb_penugasan_end_idx');
            $table->index(['desa_kelurahan_kode', 'tanggal_berakhir'], 'plkb_desa_end_idx');
            $table->timestamps();
        });

        DB::statement('ALTER TABLE penugasan_plkb ADD CONSTRAINT penugasan_plkb_date_order CHECK (tanggal_berakhir IS NULL OR tanggal_berakhir >= tanggal_mulai)');

        DB::statement('ALTER TABLE penugasan_plkb ADD CONSTRAINT penugasan_plkb_end_reason CHECK (tanggal_berakhir IS NULL OR (alasan_berakhir IS NOT NULL AND CHAR_LENGTH(TRIM(alasan_berakhir)) > 0))');

        DB::statement('ALTER TABLE penugasan_plkb ADD CONSTRAINT penugasan_plkb_cancel_reason CHECK (dibatalkan_at IS NULL OR (alasan_pembatalan IS NOT NULL AND CHAR_LENGTH(TRIM(alasan_pembatalan)) > 0))');
    }

    public function down(): void
    {
        Schema::dropIfExists('penugasan_plkb');
    }
};
