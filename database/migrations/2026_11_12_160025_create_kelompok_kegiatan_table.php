<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelompok_kegiatan', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->string('kode_kelompok', 100)->collation('utf8mb4_bin')->unique();
            $table->string('nama_kelompok', 150);
            $table->enum('jenis_kelompok', ['BKB', 'BKR', 'BKL', 'UPPKA', 'PIK-R']);
            $table->string('desa_kelurahan_kode', 20)->charset('ascii')->collation('ascii_bin');
            $table->foreign('desa_kelurahan_kode')->references('kode')->on('desa_kelurahan');
            $table->unsignedBigInteger('rw_id')->nullable();
            $table->unsignedBigInteger('rt_id')->nullable();
            $table->foreign(['rw_id', 'desa_kelurahan_kode'])->references(['id', 'desa_kelurahan_kode'])->on('rw');
            $table->foreign(['rt_id', 'rw_id'])->references(['id', 'rw_id'])->on('rt');
            $table->text('alamat_sekretariat')->nullable();
            $table->date('tanggal_pembentukan');
            $table->string('nama_ketua', 150)->nullable();
            $table->string('no_hp_ketua', 20)->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->string('nama_pembina', 150)->nullable();
            $table->text('keterangan')->nullable();
            $table->index(['jenis_kelompok', 'status_aktif', 'desa_kelurahan_kode'], 'kelompok_jenis_status_desa_idx');
            $table->timestamps();
        });

        DB::statement('ALTER TABLE kelompok_kegiatan ADD CONSTRAINT kelompok_rt_requires_rw CHECK (rt_id IS NULL OR rw_id IS NOT NULL)');
    }

    public function down(): void
    {
        Schema::dropIfExists('kelompok_kegiatan');
    }
};
