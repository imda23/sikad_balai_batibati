<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('desa_kelurahan', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->string('kode', 20)->charset('ascii')->collation('ascii_bin')->primary();
            $table->string('nama', 150);
            $table->string('kecamatan_kode', 20)->charset('ascii')->collation('ascii_bin');
            $table->foreign('kecamatan_kode')->references('kode')->on('kecamatan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('desa_kelurahan');
    }
};
