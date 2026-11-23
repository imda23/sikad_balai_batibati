<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rt', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->foreignId('rw_id')->constrained('rw');
            $table->string('nomor_rt', 10);
            $table->boolean('status_aktif')->default(true);
            $table->string('nomor_key', 10)->collation('utf8mb4_bin')->storedAs("COALESCE(NULLIF(TRIM(LEADING '0' FROM TRIM(nomor_rt)), ''), '0')");
            $table->unique(['rw_id', 'nomor_key']);
            $table->unique(['id', 'rw_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rt');
    }
};
