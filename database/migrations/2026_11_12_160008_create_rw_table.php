<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rw', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->string('desa_kelurahan_kode', 20)->charset('ascii')->collation('ascii_bin');
            $table->foreign('desa_kelurahan_kode')->references('kode')->on('desa_kelurahan');
            $table->string('nomor_rw', 10);
            $table->boolean('status_aktif')->default(true);
            $table->string('nomor_key', 10)->collation('utf8mb4_bin')->storedAs("COALESCE(NULLIF(TRIM(LEADING '0' FROM TRIM(nomor_rw)), ''), '0')");
            $table->unique(['desa_kelurahan_kode', 'nomor_key']);
            $table->unique(['id', 'desa_kelurahan_kode']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rw');
    }
};
