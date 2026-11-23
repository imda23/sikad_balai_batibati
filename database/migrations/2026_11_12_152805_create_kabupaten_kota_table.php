<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kabupaten_kota', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->string('kode', 20)->charset('ascii')->collation('ascii_bin')->primary();
            $table->string('nama', 150);
            $table->string('provinsi_kode', 20)->charset('ascii')->collation('ascii_bin');
            $table->foreign('provinsi_kode')->references('kode')->on('provinsi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kabupaten_kota');
    }
};
