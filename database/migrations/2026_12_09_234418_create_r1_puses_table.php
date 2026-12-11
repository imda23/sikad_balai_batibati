<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('r1_pus', function (Blueprint $table): void {
            $table->id();
            $table->string('desa_kelurahan_kode', 20)->charset('ascii')->collation('ascii_bin');
            $table->foreign('desa_kelurahan_kode')->references('kode')->on('desa_kelurahan')->restrictOnDelete();
            $table->date('periode');
            $table->json('angka');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->unique(['periode', 'desa_kelurahan_kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('r1_pus');
    }
};
