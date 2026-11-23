<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kader', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->char('nik', 16)->charset('ascii')->collation('ascii_bin')->unique();
            $table->string('nama_lengkap', 150);
            $table->string('jenis_kelamin', 20);
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir');
            $table->string('no_telepon', 20)->nullable();
            $table->string('provinsi_domisili_kode', 20)->charset('ascii')->collation('ascii_bin');
            $table->foreign('provinsi_domisili_kode')->references('kode')->on('provinsi');
            $table->string('kabupaten_kota_domisili_kode', 20)->charset('ascii')->collation('ascii_bin');
            $table->foreign('kabupaten_kota_domisili_kode')->references('kode')->on('kabupaten_kota');
            $table->string('kecamatan_domisili_kode', 20)->charset('ascii')->collation('ascii_bin');
            $table->foreign('kecamatan_domisili_kode')->references('kode')->on('kecamatan');
            $table->string('desa_kelurahan_domisili_kode', 20)->charset('ascii')->collation('ascii_bin');
            $table->foreign('desa_kelurahan_domisili_kode')->references('kode')->on('desa_kelurahan');
            $table->string('rw_domisili', 10)->nullable();
            $table->string('rt_domisili', 10)->nullable();
            $table->text('alamat_lengkap_tambahan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kader');
    }
};
