<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penugasan_kader_wilayah', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->foreignId('kader_id')->constrained('kader');
            $table->enum('jenis_penugasan', ['PPKBD', 'SUB_PPKBD']);
            $table->string('desa_kelurahan_kode', 20)->charset('ascii')->collation('ascii_bin')->nullable();
            $table->foreign('desa_kelurahan_kode')->references('kode')->on('desa_kelurahan');
            $table->foreignId('rw_id')->nullable()->constrained('rw');
            $table->date('tanggal_mulai');
            $table->date('tanggal_berakhir')->nullable();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->text('alasan_pembatalan')->nullable();
            $table->text('alasan_berakhir')->nullable();
            $table->unsignedBigInteger('kader_aktif_key')->nullable()->storedAs('IF(tanggal_berakhir IS NULL AND dibatalkan_at IS NULL, kader_id, NULL)')->unique();
            $table->index(['kader_id', 'tanggal_berakhir'], 'wilayah_kader_end_idx');
            $table->string('desa_aktif_key', 20)->charset('ascii')->collation('ascii_bin')->nullable()->storedAs("IF(tanggal_berakhir IS NULL AND dibatalkan_at IS NULL AND jenis_penugasan = 'PPKBD', desa_kelurahan_kode, NULL)")->unique();
            $table->unsignedBigInteger('rw_aktif_key')->nullable()->storedAs("IF(tanggal_berakhir IS NULL AND dibatalkan_at IS NULL AND jenis_penugasan = 'SUB_PPKBD', rw_id, NULL)")->unique();
            $table->index(['jenis_penugasan', 'desa_kelurahan_kode', 'tanggal_berakhir'], 'wilayah_desa_end_idx');
            $table->index(['jenis_penugasan', 'rw_id', 'tanggal_berakhir'], 'wilayah_rw_end_idx');
            $table->timestamps();
        });

        DB::statement('ALTER TABLE penugasan_kader_wilayah ADD CONSTRAINT penugasan_kader_wilayah_date_order CHECK (tanggal_berakhir IS NULL OR tanggal_berakhir >= tanggal_mulai)');

        DB::statement('ALTER TABLE penugasan_kader_wilayah ADD CONSTRAINT penugasan_kader_wilayah_end_reason CHECK (tanggal_berakhir IS NULL OR (alasan_berakhir IS NOT NULL AND CHAR_LENGTH(TRIM(alasan_berakhir)) > 0))');

        DB::statement('ALTER TABLE penugasan_kader_wilayah ADD CONSTRAINT penugasan_kader_wilayah_cancel_reason CHECK (dibatalkan_at IS NULL OR (alasan_pembatalan IS NOT NULL AND CHAR_LENGTH(TRIM(alasan_pembatalan)) > 0))');

        DB::statement("ALTER TABLE penugasan_kader_wilayah ADD CONSTRAINT penugasan_wilayah_location CHECK ((jenis_penugasan = 'PPKBD' AND desa_kelurahan_kode IS NOT NULL AND rw_id IS NULL) OR (jenis_penugasan = 'SUB_PPKBD' AND rw_id IS NOT NULL AND desa_kelurahan_kode IS NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('penugasan_kader_wilayah');
    }
};
