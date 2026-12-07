<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tim_tpk', function (Blueprint $table): void {
            $table->id();
            $table->string('desa_kelurahan_kode', 20)->charset('ascii')->collation('ascii_bin');
            $table->foreign('desa_kelurahan_kode')->references('kode')->on('desa_kelurahan');
            $this->period($table);
            $table->string('desa_aktif_key', 20)->nullable()->storedAs('IF(tanggal_berakhir IS NULL AND dibatalkan_at IS NULL, desa_kelurahan_kode, NULL)')->unique();
            $table->index(['desa_kelurahan_kode', 'tanggal_mulai']);
        });

        Schema::create('keanggotaan_tpk', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tim_tpk_id')->constrained('tim_tpk');
            $table->foreignId('kader_id')->constrained('kader');
            $table->enum('peran', ['bidan', 'pkk', 'kb']);
            $this->period($table);
            $table->unsignedBigInteger('kader_aktif_key')->nullable()->storedAs('IF(tanggal_berakhir IS NULL AND dibatalkan_at IS NULL, kader_id, NULL)')->unique();
            $table->unsignedBigInteger('tim_aktif_key')->nullable()->storedAs('IF(tanggal_berakhir IS NULL AND dibatalkan_at IS NULL, tim_tpk_id, NULL)');
            $table->unique(['tim_aktif_key', 'peran']);
            $table->index(['tim_tpk_id', 'peran', 'tanggal_mulai']);
            $table->index(['kader_id', 'tanggal_mulai']);
        });
    }

    private function period(Blueprint $table): void
    {
        $table->date('tanggal_mulai');
        $table->date('tanggal_berakhir')->nullable();
        $table->timestamp('dibatalkan_at')->nullable();
        $table->timestamps();
    }

    public function down(): void
    {
        Schema::dropIfExists('keanggotaan_tpk');
        Schema::dropIfExists('tim_tpk');
    }
};
